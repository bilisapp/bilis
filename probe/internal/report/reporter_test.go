package report

import (
	"bytes"
	"compress/gzip"
	"context"
	"encoding/json"
	"io"
	"log/slog"
	"net/http"
	"net/http/httptest"
	"strings"
	"sync"
	"testing"
	"time"

	"github.com/bilisapp/bilis/probe/internal/check"
)

var scheduled = time.Unix(1_700_000_000, 0)

func upResult(key string) check.Result {
	return check.Result{
		Key: key, URL: "https://example.com/health", Method: "GET", Scheduled: scheduled,
		DurationMs: 123.4, StatusCode: 200, Outcome: check.Up, HasCert: true, CertRemaining: 2_592_000,
	}
}

type received struct {
	mu       sync.Mutex
	payloads []map[string]any
}

func (rc *received) add(t *testing.T, r *http.Request) {
	t.Helper()

	if r.URL.Path != "/api/v1/probe/metrics" || r.Method != http.MethodPost {
		t.Errorf("%s %s", r.Method, r.URL.Path)
	}
	if r.Header.Get("Content-Encoding") != "gzip" || r.Header.Get("Content-Type") != "application/json" {
		t.Errorf("headers = %v", r.Header)
	}
	if r.Header.Get("Authorization") != "Bearer tok" {
		t.Errorf("authorization = %q", r.Header.Get("Authorization"))
	}

	zr, err := gzip.NewReader(r.Body)
	if err != nil {
		t.Fatalf("not gzip: %v", err)
	}
	raw, _ := io.ReadAll(zr)

	var m map[string]any
	if err := json.Unmarshal(raw, &m); err != nil {
		t.Fatalf("not json: %v", err)
	}

	rc.mu.Lock()
	rc.payloads = append(rc.payloads, m)
	rc.mu.Unlock()
}

func (rc *received) count() int {
	rc.mu.Lock()
	defer rc.mu.Unlock()

	return len(rc.payloads)
}

func points(payload map[string]any, metricIdx int) []any {
	rm := payload["resourceMetrics"].([]any)[0].(map[string]any)
	sm := rm["scopeMetrics"].([]any)[0].(map[string]any)
	m := sm["metrics"].([]any)[metricIdx].(map[string]any)

	return m["gauge"].(map[string]any)["dataPoints"].([]any)
}

func newReporter(url string, sleeps *[]time.Duration) *Reporter {
	return New(Options{
		BaseURL: url, Token: "tok", Version: "1.0.0", HTTP: http.DefaultClient, BatchSize: 2,
		Sleep: func(_ context.Context, d time.Duration) error {
			*sleeps = append(*sleeps, d)

			return nil
		},
	})
}

func TestFlushBatchesAndGzips(t *testing.T) {
	rc := &received{}
	srv := httptest.NewServer(http.HandlerFunc(func(_ http.ResponseWriter, r *http.Request) { rc.add(t, r) }))
	defer srv.Close()

	var sleeps []time.Duration
	r := newReporter(srv.URL, &sleeps)
	for _, k := range []string{"a", "b", "c"} {
		r.Add(upResult(k))
	}

	r.Flush(context.Background())

	if rc.count() != 2 {
		t.Fatalf("batches = %d, want 2 (batch size 2)", rc.count())
	}
	if len(points(rc.payloads[0], 0)) != 2 || len(points(rc.payloads[1], 0)) != 1 {
		t.Fatal("wrong batch split")
	}
	if r.Buffered() != 0 || r.LastFlush().IsZero() {
		t.Fatalf("buffered = %d lastFlush = %v", r.Buffered(), r.LastFlush())
	}
}

func TestRetriesOn503HonouringRetryAfter(t *testing.T) {
	rc := &received{}
	var mu sync.Mutex
	calls := 0

	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		mu.Lock()
		calls++
		n := calls
		mu.Unlock()

		switch n {
		case 1:
			w.Header().Set("Retry-After", "7")
			w.WriteHeader(http.StatusServiceUnavailable)
		case 2:
			w.Header().Set("Retry-After", "3600")
			w.WriteHeader(http.StatusTooManyRequests)
		case 3:
			w.WriteHeader(http.StatusBadGateway)
		default:
			rc.add(t, r)
		}
	}))
	defer srv.Close()

	var sleeps []time.Duration
	r := newReporter(srv.URL, &sleeps)
	r.Add(upResult("a"))
	r.Flush(context.Background())

	want := []time.Duration{7 * time.Second, 60 * time.Second, time.Second}
	if len(sleeps) != len(want) {
		t.Fatalf("sleeps = %v, want %v", sleeps, want)
	}
	for i := range want {
		if sleeps[i] != want[i] {
			t.Fatalf("sleeps = %v, want %v", sleeps, want)
		}
	}
	if rc.count() != 1 {
		t.Fatalf("delivered = %d", rc.count())
	}
}

func TestDropsBatchOn4xx(t *testing.T) {
	calls := 0
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		calls++
		w.WriteHeader(http.StatusUnprocessableEntity)
	}))
	defer srv.Close()

	var sleeps []time.Duration
	r := newReporter(srv.URL, &sleeps)
	r.Add(upResult("a"))
	r.Flush(context.Background())

	if calls != 1 || len(sleeps) != 0 || r.Buffered() != 0 {
		t.Fatalf("calls=%d sleeps=%v buffered=%d", calls, sleeps, r.Buffered())
	}
}

func TestLogsWhyABatchWasRejected(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		w.WriteHeader(http.StatusUnauthorized)
		_, _ = w.Write([]byte("{\n  \"message\": \"Unknown probe token tok.\"}" + strings.Repeat(" x", 5000)))
	}))
	defer srv.Close()

	var logs bytes.Buffer
	r := New(Options{BaseURL: srv.URL, Token: "tok", HTTP: http.DefaultClient, Log: slog.New(slog.NewJSONHandler(&logs, nil))})
	r.Add(upResult("a"))
	r.Flush(context.Background())

	var line struct {
		Status   int    `json:"status"`
		Response string `json:"response"`
	}
	if err := json.Unmarshal(logs.Bytes(), &line); err != nil {
		t.Fatalf("log = %s: %v", logs.String(), err)
	}
	if line.Status != 401 || !strings.HasPrefix(line.Response, `{ "message": "Unknown probe `) {
		t.Fatalf("line = %+v", line)
	}
	if strings.Contains(line.Response, "tok.") || len([]rune(line.Response)) > maxSnippet+1 {
		t.Fatalf("response not redacted or capped: %q", line.Response)
	}
}

func TestCancelledFlushRequeuesBatch(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		w.WriteHeader(http.StatusServiceUnavailable)
	}))
	defer srv.Close()

	ctx, cancel := context.WithCancel(context.Background())
	r := New(Options{
		BaseURL: srv.URL, Token: "tok", Version: "1", HTTP: http.DefaultClient,
		Sleep: func(context.Context, time.Duration) error { cancel(); return context.Canceled },
	})
	r.Add(upResult("a"))
	r.Add(upResult("b"))
	r.Flush(ctx)

	if r.Buffered() != 2 {
		t.Fatalf("buffered = %d, want the batch back", r.Buffered())
	}
}

func TestBufferDropsOldest(t *testing.T) {
	r := New(Options{BaseURL: "http://unused", HTTP: http.DefaultClient, MaxBuffer: 3, BatchSize: 10})
	for _, k := range []string{"1", "2", "3", "4", "5"} {
		r.Add(upResult(k))
	}

	batch, _ := r.take()
	if len(batch) != 3 || batch[0].Key != "3" || batch[2].Key != "5" {
		t.Fatalf("batch = %v", batch)
	}
	if r.dropped != 2 {
		t.Fatalf("dropped = %d", r.dropped)
	}
}

func TestRetryAfterParsing(t *testing.T) {
	if retryAfter("5") != 5*time.Second || retryAfter("") != 0 || retryAfter("junk") != 0 || retryAfter("-3") != 0 {
		t.Fatal("seconds form")
	}

	date := time.Now().Add(30 * time.Second).UTC().Format(http.TimeFormat)
	if got := retryAfter(date); got < 25*time.Second || got > 31*time.Second {
		t.Fatalf("date form = %s", got)
	}
}

func TestRunFlushesWhenBatchIsFull(t *testing.T) {
	rc := &received{}
	srv := httptest.NewServer(http.HandlerFunc(func(_ http.ResponseWriter, r *http.Request) { rc.add(t, r) }))
	defer srv.Close()

	r := New(Options{BaseURL: srv.URL, Token: "tok", HTTP: http.DefaultClient, BatchSize: 2, FlushInterval: time.Hour})

	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	go r.Run(ctx)

	r.Add(upResult("a"))
	r.Add(upResult("b"))

	deadline := time.Now().Add(2 * time.Second)
	for rc.count() == 0 {
		if time.Now().After(deadline) {
			t.Fatal("a full batch was not flushed before the interval")
		}
		time.Sleep(5 * time.Millisecond)
	}
}
