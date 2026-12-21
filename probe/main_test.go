package main

import (
	"bytes"
	"encoding/json"
	"net/http"
	"net/http/httptest"
	"os"
	"sync/atomic"
	"testing"
	"time"

	"github.com/bilisapp/bilis/probe/internal/config"
	"github.com/bilisapp/bilis/probe/internal/report"
	"github.com/bilisapp/bilis/probe/internal/scheduler"
)

func env(m map[string]string) func(string) string { return func(k string) string { return m[k] } }

func TestParseSettings(t *testing.T) {
	s, err := parseSettings(nil, env(map[string]string{
		"BILIS_URL": "https://bilis.app/", "BILIS_PROBE_TOKEN": "t", "BILIS_PROBE_ALLOW_PRIVATE": "true",
	}))
	if err != nil {
		t.Fatal(err)
	}
	if s.url != "https://bilis.app" || s.concurrency != 256 || !s.allowPrivate {
		t.Fatalf("settings = %+v", s)
	}

	s, err = parseSettings([]string{"-concurrency", "8", "-url", "http://localhost"}, env(map[string]string{
		"BILIS_URL": "https://bilis.app", "BILIS_PROBE_TOKEN": "t", "BILIS_PROBE_CONCURRENCY": "64",
	}))
	if err != nil || s.concurrency != 8 || s.url != "http://localhost" {
		t.Fatalf("flags must override env: %+v %v", s, err)
	}

	for _, bad := range []map[string]string{
		{"BILIS_PROBE_TOKEN": "t"},
		{"BILIS_URL": "https://bilis.app"},
		{"BILIS_URL": "bilis.app", "BILIS_PROBE_TOKEN": "t"},
		{"BILIS_URL": "https://bilis.app", "BILIS_PROBE_TOKEN": "t", "BILIS_PROBE_CONCURRENCY": "x"},
	} {
		if _, err := parseSettings(nil, env(bad)); err == nil {
			t.Errorf("expected an error for %v", bad)
		}
	}
}

// The flag package prints defaults in its usage text, so a token default would leak.
func TestUsageNeverPrintsTheToken(t *testing.T) {
	for _, arg := range []string{"-h", "-no-such-flag"} {
		out := captureStderr(t, func() {
			if _, err := parseSettings([]string{arg}, env(map[string]string{
				"BILIS_URL": "https://bilis.app", "BILIS_PROBE_TOKEN": "s3cr3t-token",
			})); err == nil {
				t.Errorf("%s: expected an error", arg)
			}
		})

		if !bytes.Contains(out, []byte("-token")) {
			t.Fatalf("%s: no usage captured: %s", arg, out)
		}
		if bytes.Contains(out, []byte("s3cr3t-token")) {
			t.Fatalf("%s: usage prints the token: %s", arg, out)
		}
	}
}

func TestTokenFlagOverridesEnv(t *testing.T) {
	vars := env(map[string]string{"BILIS_URL": "https://bilis.app", "BILIS_PROBE_TOKEN": "from-env"})

	if s, err := parseSettings(nil, vars); err != nil || s.token != "from-env" {
		t.Fatalf("token = %q err = %v", s.token, err)
	}
	if s, err := parseSettings([]string{"-token", "from-flag"}, vars); err != nil || s.token != "from-flag" {
		t.Fatalf("token = %q err = %v", s.token, err)
	}
}

func captureStderr(t *testing.T, fn func()) []byte {
	t.Helper()

	f, err := os.CreateTemp(t.TempDir(), "stderr")
	if err != nil {
		t.Fatal(err)
	}
	defer func() { _ = f.Close() }()

	old := os.Stderr
	os.Stderr = f
	defer func() { os.Stderr = old }()

	fn()

	out, err := os.ReadFile(f.Name())
	if err != nil {
		t.Fatal(err)
	}

	return out
}

func TestHealthz(t *testing.T) {
	var lastSync, pollInterval atomic.Int64
	sched := scheduler.New(scheduler.RealClock, 1, nil)
	rep := report.New(report.Options{BaseURL: "http://unused", HTTP: http.DefaultClient})
	h := healthHandler(&lastSync, &pollInterval, sched, rep)

	rec := httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/healthz", nil))
	if rec.Code != http.StatusServiceUnavailable {
		t.Fatalf("never synced: code = %d", rec.Code)
	}

	lastSync.Store(time.Now().UnixNano())
	rec = httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/healthz", nil))
	if rec.Code != http.StatusOK {
		t.Fatalf("synced: code = %d", rec.Code)
	}

	var body map[string]any
	if err := json.Unmarshal(rec.Body.Bytes(), &body); err != nil || body["status"] != "ok" || body["last_sync"] == nil {
		t.Fatalf("body = %s", rec.Body.String())
	}

	lastSync.Store(time.Now().Add(-6 * time.Minute).UnixNano())
	rec = httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/healthz", nil))
	if rec.Code != http.StatusServiceUnavailable {
		t.Fatalf("stale: code = %d", rec.Code)
	}

	// The slowest poll Bilis can ask for must not read as stale between polls.
	pollInterval.Store(int64(config.MaxPollInterval))
	lastSync.Store(time.Now().Add(-11 * time.Minute).UnixNano())
	rec = httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/healthz", nil))
	if rec.Code != http.StatusOK {
		t.Fatalf("between slow polls: code = %d", rec.Code)
	}

	lastSync.Store(time.Now().Add(-31 * time.Minute).UnixNano())
	rec = httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/healthz", nil))
	if rec.Code != http.StatusServiceUnavailable {
		t.Fatalf("stale at a slow poll: code = %d", rec.Code)
	}
}
