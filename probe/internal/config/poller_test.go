package config

import (
	"context"
	"log/slog"
	"net/http"
	"net/http/httptest"
	"testing"
	"time"
)

// pollerRig drives poll() one fetch at a time against scripted statuses.
type pollerRig struct {
	poller      *Poller
	interval    time.Duration
	authBackoff time.Duration
	synced      bool
	applied     int
	syncs       int
}

func newPollerRig(t *testing.T, statuses ...int) *pollerRig {
	t.Helper()

	calls := 0
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		if calls >= len(statuses) {
			t.Errorf("unexpected fetch %d", calls+1)
			w.WriteHeader(http.StatusTeapot)

			return
		}

		status := statuses[calls]
		calls++

		if status == http.StatusOK {
			w.Header().Set("ETag", `"v1"`)
			_, _ = w.Write([]byte(`{"probe":{"name":"eu-1"},"poll_interval":120,"targets":[]}`))

			return
		}

		w.WriteHeader(status)
	}))
	t.Cleanup(srv.Close)

	rig := &pollerRig{interval: DefaultPollInterval}
	rig.poller = &Poller{
		Client: NewClient(srv.URL, "t", "dev", srv.Client()),
		Log:    slog.New(slog.DiscardHandler),
		Apply:  func(*Config) { rig.applied++ },
		OnSync: func(time.Time) { rig.syncs++ },
	}

	return rig
}

func (r *pollerRig) poll() time.Duration {
	return r.poller.poll(context.Background(), &r.interval, &r.authBackoff, &r.synced)
}

func (r *pollerRig) expectWaits(t *testing.T, want ...time.Duration) {
	t.Helper()

	for i, w := range want {
		if got := r.poll(); got != w {
			t.Fatalf("poll %d waits %s, want %s", i+1, got, w)
		}
	}
}

func TestPollRetriesSoonUntilTheFirstSync(t *testing.T) {
	rig := newPollerRig(t, 500, 503, 200, 500)

	// Before the first config there is nothing to run, so retry quickly; after
	// it, the last good config keeps running and the normal interval is enough.
	rig.expectWaits(t, bootRetry, bootRetry, 2*time.Minute, 2*time.Minute)

	if rig.applied != 1 || rig.syncs != 1 {
		t.Fatalf("applied = %d syncs = %d", rig.applied, rig.syncs)
	}
}

func TestPollBacksOffOnARejectedToken(t *testing.T) {
	rig := newPollerRig(t, 401, 403, 401, 401, 401, 200, 401)

	rig.expectWaits(t, time.Minute, 2*time.Minute, 4*time.Minute, maxAuthBackoff, maxAuthBackoff,
		2*time.Minute, // accepted: back to the served interval
		2*time.Minute, // and the backoff starts over
	)

	if rig.applied != 1 || rig.syncs != 1 {
		t.Fatalf("applied = %d syncs = %d", rig.applied, rig.syncs)
	}
}

func TestPollNotModifiedSyncsWithoutApplying(t *testing.T) {
	rig := newPollerRig(t, 200, 304, 304)

	rig.expectWaits(t, 2*time.Minute, 2*time.Minute, 2*time.Minute)

	if rig.applied != 1 || rig.syncs != 3 {
		t.Fatalf("applied = %d syncs = %d, want 1 and 3", rig.applied, rig.syncs)
	}
}
