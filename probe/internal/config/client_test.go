package config

import (
	"context"
	"errors"
	"net/http"
	"net/http/httptest"
	"sync/atomic"
	"testing"
	"time"
)

const sampleConfig = `{
  "probe": {"name": "eu-1", "region": "eu-west", "shard": 0, "shards": 1},
  "poll_interval": 5,
  "unknown": {"ignored": true},
  "targets": [
    {"key": "a1", "url": "https://example.com/health", "method": "get", "headers": {"X-Token": "abc"},
     "interval": 60, "timeout": 10, "follow_redirects": true,
     "validations": [{"type": "json_path", "path": "$.status", "value": "ok"}]},
    {"key": "a1", "url": "https://example.com/dup", "interval": 60},
    {"key": "b2", "url": "ftp://example.com", "interval": 60},
    {"key": "", "url": "https://example.com", "interval": 60},
    {"key": "c3", "url": "http://example.com", "interval": 10, "timeout": 0}
  ]
}`

func TestFetchUsesETagAndHandles304(t *testing.T) {
	var calls atomic.Int32

	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		calls.Add(1)

		if r.URL.Path != "/api/v1/probe/config" {
			t.Errorf("path = %q", r.URL.Path)
		}
		if got := r.Header.Get("Authorization"); got != "Bearer secret" {
			t.Errorf("authorization = %q", got)
		}
		if got := r.Header.Get("Accept"); got != "application/json" {
			t.Errorf("accept = %q", got)
		}
		if got := r.Header.Get("User-Agent"); got != "bilis-probe/1.2.3" {
			t.Errorf("user-agent = %q", got)
		}

		if r.Header.Get("If-None-Match") == `"v1"` {
			w.WriteHeader(http.StatusNotModified)

			return
		}

		w.Header().Set("ETag", `"v1"`)
		_, _ = w.Write([]byte(sampleConfig))
	}))
	defer srv.Close()

	c := NewClient(srv.URL+"/", "secret", "1.2.3", srv.Client())

	cfg, err := c.Fetch(context.Background())
	if err != nil || cfg == nil {
		t.Fatalf("first fetch: cfg=%v err=%v", cfg, err)
	}
	if cfg.Probe.Name != "eu-1" {
		t.Errorf("probe name = %q", cfg.Probe.Name)
	}

	cfg, err = c.Fetch(context.Background())
	if err != nil || cfg != nil {
		t.Fatalf("second fetch should be 304: cfg=%v err=%v", cfg, err)
	}
	if calls.Load() != 2 {
		t.Errorf("calls = %d", calls.Load())
	}
}

func TestFetchUnauthorized(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		w.WriteHeader(http.StatusForbidden)
	}))
	defer srv.Close()

	_, err := NewClient(srv.URL, "bad", "dev", srv.Client()).Fetch(context.Background())

	var se *StatusError
	if !errors.As(err, &se) || !se.Unauthorized() {
		t.Fatalf("err = %v, want unauthorized StatusError", err)
	}
}

func TestNormalize(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		_, _ = w.Write([]byte(sampleConfig))
	}))
	defer srv.Close()

	cfg, err := NewClient(srv.URL, "t", "dev", srv.Client()).Fetch(context.Background())
	if err != nil {
		t.Fatal(err)
	}

	if dropped := cfg.Normalize(); dropped != 3 {
		t.Errorf("dropped = %d, want 3", dropped)
	}
	if len(cfg.Targets) != 2 {
		t.Fatalf("targets = %d", len(cfg.Targets))
	}

	a := cfg.Targets[0]
	if a.Method != "GET" || a.Headers["X-Token"] != "abc" || !a.FollowRedirects || a.Validations[0].Path != "$.status" {
		t.Errorf("target a = %+v", a)
	}

	c := cfg.Targets[1]
	if c.Interval != MinTargetInterval || c.Timeout != DefaultTimeout || c.Method != "GET" {
		t.Errorf("target c = %+v", c)
	}

	if got := cfg.Poll(); got != MinPollInterval {
		t.Errorf("poll = %s, want clamp to %s", got, MinPollInterval)
	}
}

func TestPollClamp(t *testing.T) {
	cases := map[int]time.Duration{0: DefaultPollInterval, 5: MinPollInterval, 120: 120 * time.Second, 9999: MaxPollInterval}
	for in, want := range cases {
		c := Config{PollInterval: in}
		if got := c.Poll(); got != want {
			t.Errorf("Poll(%d) = %s, want %s", in, got, want)
		}
	}
}

func TestAuthBackoffCapsAtFiveMinutes(t *testing.T) {
	d := time.Duration(0)
	for range 10 {
		d = nextAuthBackoff(d, time.Minute)
	}
	if d != maxAuthBackoff {
		t.Errorf("backoff = %s", d)
	}
}

func TestJitterWithinTenPercent(t *testing.T) {
	for range 1000 {
		got := jitter(time.Minute)
		if got < 54*time.Second || got > 66*time.Second {
			t.Fatalf("jitter = %s", got)
		}
	}
}
