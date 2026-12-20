package main

import (
	"encoding/json"
	"net/http"
	"net/http/httptest"
	"sync/atomic"
	"testing"
	"time"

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

func TestHealthz(t *testing.T) {
	var lastSync atomic.Int64
	sched := scheduler.New(scheduler.RealClock, 1, nil)
	rep := report.New(report.Options{BaseURL: "http://unused", HTTP: http.DefaultClient})
	h := healthHandler(&lastSync, sched, rep)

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
}
