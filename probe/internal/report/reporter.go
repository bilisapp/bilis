package report

import (
	"bytes"
	"compress/gzip"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"log/slog"
	"net/http"
	"strconv"
	"strings"
	"sync"
	"sync/atomic"
	"time"

	"github.com/bilisapp/bilis/probe/internal/check"
)

// Defaults for Options.
const (
	DefaultBatchSize     = 1000
	DefaultMaxBuffer     = 100_000
	DefaultFlushInterval = 10 * time.Second
	DefaultMaxBackoff    = 60 * time.Second
)

// Options configure a Reporter. Zero values take the defaults.
type Options struct {
	BaseURL string
	Token   string
	Version string
	HTTP    *http.Client
	Log     *slog.Logger

	BatchSize     int
	MaxBuffer     int
	FlushInterval time.Duration
	MaxBackoff    time.Duration
	// Sleep waits d or until ctx is done (tests replace it).
	Sleep func(ctx context.Context, d time.Duration) error
}

// Reporter buffers results and posts them in batches. Add never blocks.
type Reporter struct {
	opts      Options
	endpoint  string
	userAgent string

	mu        sync.Mutex
	buf       []check.Result
	probeName string
	dropped   uint64

	full      chan struct{}
	lastFlush atomic.Int64
}

// New builds a reporter posting to {BaseURL}/api/v1/probe/metrics.
func New(opts Options) *Reporter {
	if opts.BatchSize <= 0 {
		opts.BatchSize = DefaultBatchSize
	}
	if opts.MaxBuffer <= 0 {
		opts.MaxBuffer = DefaultMaxBuffer
	}
	if opts.FlushInterval <= 0 {
		opts.FlushInterval = DefaultFlushInterval
	}
	if opts.MaxBackoff <= 0 {
		opts.MaxBackoff = DefaultMaxBackoff
	}
	if opts.Sleep == nil {
		opts.Sleep = sleep
	}
	if opts.Log == nil {
		opts.Log = slog.New(slog.DiscardHandler)
	}

	return &Reporter{
		opts:      opts,
		endpoint:  strings.TrimRight(opts.BaseURL, "/") + "/api/v1/probe/metrics",
		userAgent: "bilis-probe/" + opts.Version,
		full:      make(chan struct{}, 1),
	}
}

// SetProbeName sets the probe.name resource attribute for later flushes.
func (r *Reporter) SetProbeName(name string) {
	r.mu.Lock()
	r.probeName = name
	r.mu.Unlock()
}

// Add buffers one result, dropping the oldest when the buffer is full.
func (r *Reporter) Add(res check.Result) {
	r.mu.Lock()
	r.buf = append(r.buf, res)
	if over := len(r.buf) - r.opts.MaxBuffer; over > 0 {
		r.buf = r.buf[over:]
		r.dropped += uint64(over)
	}
	n := len(r.buf)
	r.mu.Unlock()

	if n >= r.opts.BatchSize {
		select {
		case r.full <- struct{}{}:
		default:
		}
	}
}

// Buffered is the number of results waiting to be sent.
func (r *Reporter) Buffered() int {
	r.mu.Lock()
	defer r.mu.Unlock()

	return len(r.buf)
}

// LastFlush is when a batch was last accepted by Bilis (zero if never).
func (r *Reporter) LastFlush() time.Time {
	n := r.lastFlush.Load()
	if n == 0 {
		return time.Time{}
	}

	return time.Unix(0, n)
}

// Run flushes every FlushInterval or whenever a full batch is waiting, until ctx is done.
func (r *Reporter) Run(ctx context.Context) {
	ticker := time.NewTicker(r.opts.FlushInterval)
	defer ticker.Stop()

	for {
		select {
		case <-ctx.Done():
			return
		case <-ticker.C:
		case <-r.full:
		}

		r.warnDropped()
		r.Flush(ctx)
	}
}

// Flush sends everything buffered, batch by batch, retrying each until it is
// accepted, rejected or ctx ends. An interrupted batch goes back to the front.
func (r *Reporter) Flush(ctx context.Context) {
	for {
		batch, name := r.take()
		if len(batch) == 0 {
			return
		}

		if !r.deliver(ctx, batch, name) {
			r.requeue(batch)

			return
		}
	}
}

func (r *Reporter) take() ([]check.Result, string) {
	r.mu.Lock()
	defer r.mu.Unlock()

	n := min(len(r.buf), r.opts.BatchSize)
	batch := make([]check.Result, n)
	copy(batch, r.buf[:n])
	r.buf = r.buf[n:]

	return batch, r.probeName
}

func (r *Reporter) requeue(batch []check.Result) {
	r.mu.Lock()
	defer r.mu.Unlock()

	r.buf = append(batch, r.buf...)
	if over := len(r.buf) - r.opts.MaxBuffer; over > 0 {
		r.buf = r.buf[over:]
		r.dropped += uint64(over)
	}
}

func (r *Reporter) warnDropped() {
	r.mu.Lock()
	dropped := r.dropped
	r.dropped = 0
	r.mu.Unlock()

	if dropped > 0 {
		r.opts.Log.Warn("report buffer full; dropped the oldest runs", "dropped", dropped, "max_buffer", r.opts.MaxBuffer)
	}
}

// deliver posts one batch. It returns true when the batch is done with
// (accepted or rejected for good) and false when ctx ended first.
func (r *Reporter) deliver(ctx context.Context, batch []check.Result, probeName string) bool {
	body, err := r.encode(batch, probeName)
	if err != nil {
		r.opts.Log.Error("cannot encode report; dropping batch", "runs", len(batch), "error", err.Error())

		return true
	}

	backoff := time.Second

	for attempt := 1; ; attempt++ {
		wait, err := r.post(ctx, body)
		if err == nil {
			r.lastFlush.Store(time.Now().UnixNano())

			return true
		}

		var perm *permanentError
		if errors.As(err, &perm) {
			r.opts.Log.Error("report rejected; dropping batch", "runs", len(batch), "status", perm.status,
				"response", r.snippet(perm.body))

			return true
		}

		if ctx.Err() != nil {
			return false
		}

		if wait <= 0 {
			wait = backoff
			backoff = min(backoff*2, r.opts.MaxBackoff)
		}

		wait = min(wait, r.opts.MaxBackoff)

		r.opts.Log.Warn("report failed; retrying", "runs", len(batch), "attempt", attempt,
			"retry_in", wait.String(), "error", err.Error())

		if r.opts.Sleep(ctx, wait) != nil {
			return false
		}
	}
}

func (r *Reporter) encode(batch []check.Result, probeName string) ([]byte, error) {
	raw, err := BuildPayload(batch, r.opts.Version, probeName)
	if err != nil {
		return nil, err
	}

	var buf bytes.Buffer
	zw := gzip.NewWriter(&buf)
	if _, err := zw.Write(raw); err != nil {
		return nil, err
	}
	if err := zw.Close(); err != nil {
		return nil, err
	}

	return buf.Bytes(), nil
}

// maxSnippet is how much of a rejection's body is logged, in runes.
const maxSnippet = 300

// snippet makes a response body fit for one log line: whitespace collapsed,
// length capped and our own token removed should a proxy echo the request.
func (r *Reporter) snippet(body []byte) string {
	s := strings.Join(strings.Fields(strings.ToValidUTF8(string(body), "")), " ")
	if r.opts.Token != "" {
		s = strings.ReplaceAll(s, r.opts.Token, "<redacted>")
	}

	if runes := []rune(s); len(runes) > maxSnippet {
		s = string(runes[:maxSnippet]) + "…"
	}

	return s
}

type permanentError struct {
	status int
	body   []byte
}

func (e *permanentError) Error() string { return fmt.Sprintf("HTTP %d", e.status) }

// post sends one encoded batch. A retryable failure returns the server's
// Retry-After (0 when absent); a permanent one returns *permanentError.
func (r *Reporter) post(ctx context.Context, body []byte) (time.Duration, error) {
	req, err := http.NewRequestWithContext(ctx, http.MethodPost, r.endpoint, bytes.NewReader(body))
	if err != nil {
		return 0, err
	}

	req.Header.Set("Authorization", "Bearer "+r.opts.Token)
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Content-Encoding", "gzip")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("User-Agent", r.userAgent)

	resp, err := r.opts.HTTP.Do(req)
	if err != nil {
		return 0, err
	}

	defer func() { _ = resp.Body.Close() }()

	respBody, _ := io.ReadAll(io.LimitReader(resp.Body, 1<<20))

	switch {
	case resp.StatusCode >= 200 && resp.StatusCode <= 299:
		r.logPartialSuccess(respBody)

		return 0, nil
	case resp.StatusCode == http.StatusTooManyRequests || resp.StatusCode >= 500:
		return retryAfter(resp.Header.Get("Retry-After")), fmt.Errorf("HTTP %d", resp.StatusCode)
	default:
		return 0, &permanentError{status: resp.StatusCode, body: respBody}
	}
}

func (r *Reporter) logPartialSuccess(body []byte) {
	var parsed struct {
		PartialSuccess *struct {
			RejectedDataPoints json.RawMessage `json:"rejectedDataPoints"`
			ErrorMessage       string          `json:"errorMessage"`
		} `json:"partialSuccess"`
	}

	if json.Unmarshal(body, &parsed) != nil || parsed.PartialSuccess == nil {
		return
	}

	ps := parsed.PartialSuccess
	rejected := strings.Trim(string(ps.RejectedDataPoints), `"`)

	if (rejected == "" || rejected == "0") && ps.ErrorMessage == "" {
		return
	}

	r.opts.Log.Warn("Bilis rejected part of a report", "rejected_data_points", rejected, "error", ps.ErrorMessage)
}

// retryAfter parses delta-seconds or an HTTP date; 0 when absent or invalid.
func retryAfter(v string) time.Duration {
	v = strings.TrimSpace(v)
	if v == "" {
		return 0
	}

	if secs, err := strconv.Atoi(v); err == nil {
		if secs <= 0 {
			return 0
		}

		return time.Duration(secs) * time.Second
	}

	if at, err := http.ParseTime(v); err == nil {
		return max(time.Until(at), 0)
	}

	return 0
}

func sleep(ctx context.Context, d time.Duration) error {
	t := time.NewTimer(d)
	defer t.Stop()

	select {
	case <-ctx.Done():
		return ctx.Err()
	case <-t.C:
		return nil
	}
}
