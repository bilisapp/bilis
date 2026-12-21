// Package check runs one HTTP(S) check and classifies its outcome. It never
// retries and never decides whether a target is up overall — it reports facts.
package check

import (
	"context"
	"crypto/tls"
	"crypto/x509"
	"errors"
	"fmt"
	"io"
	"net"
	"net/http"
	"net/url"
	"strings"
	"time"

	"github.com/bilisapp/bilis/probe/internal/config"
)

const (
	// MaxBody is how much of a body is kept for validations; the rest is counted.
	MaxBody = 5 << 20
	// MaxRead is how much of a body is read at all. A larger body stops being
	// downloaded there and its size is reported as MaxRead: a probe is not a
	// way to pull unbounded data through Bilis's network.
	MaxRead = 32 << 20
	// MaxRedirects is how many redirects a following check accepts.
	MaxRedirects = 10
	// UserAgent is sent unless the target sets its own.
	UserAgent = "Bilis-Uptime/1.0 (+https://bilis.app)"

	maxMessage = 300
)

// Result values.
const (
	Up   = "up"
	Down = "down"

	CauseTransport  = "transport"
	CauseStatus     = "status"
	CauseValidation = "validation"
)

var errTooManyRedirects = fmt.Errorf("stopped after %d redirects", MaxRedirects)

// Result is the facts of one run.
type Result struct {
	Key    string
	URL    string
	Method string
	// Scheduled is the run's scheduled start (wall clock); it becomes timeUnixNano.
	Scheduled  time.Time
	DurationMs float64
	// StatusCode is 0 when no response arrived.
	StatusCode     int
	Outcome        string
	Cause          string
	ErrorMessage   string
	ValidationType string
	// CertRemaining is the leaf certificate's seconds until NotAfter, valid when HasCert.
	CertRemaining int64
	HasCert       bool
	// Aborted is set when the probe itself was shutting down mid-run; such a
	// result says nothing about the target and is not reported.
	Aborted bool
}

// Options configure a Runner.
type Options struct {
	// AllowPrivate disables the private-address guard.
	AllowPrivate bool
	// RootCAs replaces the system roots (tests only).
	RootCAs *x509.CertPool
}

// Runner executes checks. It is safe for concurrent use.
type Runner struct {
	transport *http.Transport
}

// NewRunner builds a runner whose connections are never reused, so every run
// pays (and measures) its own DNS, connect and TLS handshake.
func NewRunner(opts Options) *Runner {
	dialer := &net.Dialer{KeepAlive: -1}
	if !opts.AllowPrivate {
		dialer.Control = dialControl
	}

	return &Runner{transport: &http.Transport{
		Proxy:                  nil,
		DialContext:            dialer.DialContext,
		TLSClientConfig:        &tls.Config{MinVersion: tls.VersionTLS12, RootCAs: opts.RootCAs},
		DisableKeepAlives:      true,
		ForceAttemptHTTP2:      true,
		MaxResponseHeaderBytes: 1 << 20,
	}}
}

// Run executes t once. parent cancelling means the probe is stopping, which
// marks the result Aborted; the target's own timeout is a transport failure.
func (r *Runner) Run(parent context.Context, t config.Target, scheduled time.Time) Result {
	res := Result{Key: t.Key, URL: t.URL, Method: t.Method, Scheduled: scheduled}

	timeout := t.TimeoutDuration()
	if timeout <= 0 {
		timeout = config.DefaultTimeout * time.Second
	}

	ctx, cancel := context.WithTimeout(parent, timeout)
	defer cancel()

	var reqBody io.Reader
	if t.Body != "" {
		reqBody = strings.NewReader(t.Body)
	}

	req, err := http.NewRequestWithContext(ctx, t.Method, t.URL, reqBody)
	if err != nil {
		return transportFailure(res, "invalid request", 0)
	}

	for k, v := range t.Headers {
		if strings.EqualFold(k, "Host") {
			req.Host = v

			continue
		}

		req.Header.Set(k, v)
	}

	if req.Header.Get("User-Agent") == "" {
		req.Header.Set("User-Agent", UserAgent)
	}

	client := &http.Client{Transport: r.transport, CheckRedirect: redirectPolicy(t.FollowRedirects)}

	start := time.Now()
	body, size, resp, err := r.fetch(client, req, needsBody(t.Validations))
	elapsed := msSince(start)

	if parent.Err() != nil {
		res.Aborted = true

		return res
	}

	if err != nil {
		msg := describe(err, timeout)
		if ctx.Err() == context.DeadlineExceeded {
			msg = fmt.Sprintf("timeout after %s", timeout)
		}

		return transportFailure(res, sanitize(msg, t), elapsed)
	}

	res.DurationMs = elapsed
	res.StatusCode = resp.StatusCode

	if resp.TLS != nil && len(resp.TLS.PeerCertificates) > 0 {
		res.HasCert = true
		res.CertRemaining = int64(time.Until(resp.TLS.PeerCertificates[0].NotAfter) / time.Second)
	}

	switch {
	case !statusOK(resp.StatusCode):
		res.Outcome, res.Cause = Down, CauseStatus
		res.ErrorMessage = fmt.Sprintf("HTTP %d", resp.StatusCode)
	default:
		if f := Validate(body, size, t.Validations); f != nil {
			res.Outcome, res.Cause = Down, CauseValidation
			res.ValidationType = f.Type
			res.ErrorMessage = sanitize(f.Message, t)
		} else {
			res.Outcome = Up
		}
	}

	return res
}

func statusOK(code int) bool {
	return code >= 200 && code <= 399
}

// fetch sends req and reads the body up to MaxRead, returning its size. The
// first MaxBody bytes are kept only when keepBody asks for them and the status
// lets validations run; everything else is counted and discarded.
func (r *Runner) fetch(client *http.Client, req *http.Request, keepBody bool) ([]byte, int64, *http.Response, error) {
	resp, err := client.Do(req)
	if err != nil {
		return nil, 0, nil, err
	}

	defer func() { _ = resp.Body.Close() }()

	var body []byte

	if keepBody && statusOK(resp.StatusCode) {
		body, err = io.ReadAll(io.LimitReader(resp.Body, MaxBody))
		if err != nil {
			return nil, 0, nil, err
		}
	}

	rest, err := io.Copy(io.Discard, io.LimitReader(resp.Body, MaxRead-int64(len(body))))
	if err != nil {
		return nil, 0, nil, err
	}

	return body, int64(len(body)) + rest, resp, nil
}

func redirectPolicy(follow bool) func(*http.Request, []*http.Request) error {
	if !follow {
		return func(*http.Request, []*http.Request) error { return http.ErrUseLastResponse }
	}

	return func(_ *http.Request, via []*http.Request) error {
		if len(via) > MaxRedirects {
			return errTooManyRedirects
		}

		return nil
	}
}

func transportFailure(res Result, msg string, elapsed float64) Result {
	res.Outcome, res.Cause = Down, CauseTransport
	res.ErrorMessage = msg
	res.DurationMs = elapsed
	res.StatusCode = 0

	return res
}

// describe renders err as a short message that never carries the URL: Go's
// `Get "url": ...` wrapper is peeled off and well-known causes are named.
func describe(err error, timeout time.Duration) string {
	var urlErr *url.Error
	if errors.As(err, &urlErr) {
		err = urlErr.Err
	}

	var (
		dnsErr    *net.DNSError
		certErr   *tls.CertificateVerificationError
		recordErr tls.RecordHeaderError
		opErr     *net.OpError
		netErr    net.Error
	)

	switch {
	case errors.Is(err, ErrAddressNotAllowed):
		return ErrAddressNotAllowed.Error()
	case errors.Is(err, errTooManyRedirects):
		return errTooManyRedirects.Error()
	case errors.Is(err, context.DeadlineExceeded), errors.As(err, &netErr) && netErr.Timeout():
		return fmt.Sprintf("timeout after %s", timeout)
	case errors.As(err, &dnsErr):
		if dnsErr.IsNotFound {
			return "dns: no such host"
		}

		return "dns: " + dnsErr.Err
	case errors.As(err, &certErr):
		return "tls: " + strings.TrimPrefix(certErr.Err.Error(), "tls: ")
	case errors.As(err, &recordErr):
		return "tls: server did not answer with TLS"
	case errors.As(err, &opErr):
		if opErr.Err != nil {
			return opErr.Op + ": " + opErr.Err.Error()
		}

		return opErr.Op + " failed"
	case errors.Is(err, io.ErrUnexpectedEOF), errors.Is(err, io.EOF):
		return "connection closed before the response was complete"
	}

	return err.Error()
}

// sanitize strips anything the target configured that must not leave the
// probe in a message — the URL and header values — and caps its length.
func sanitize(msg string, t config.Target) string {
	if t.URL != "" {
		msg = strings.ReplaceAll(msg, t.URL, "<url>")
	}

	for _, v := range t.Headers {
		if len(v) >= 4 {
			msg = strings.ReplaceAll(msg, v, "<redacted>")
		}
	}

	if len(msg) > maxMessage {
		msg = strings.ToValidUTF8(msg[:maxMessage], "")
	}

	return msg
}

func msSince(start time.Time) float64 {
	return float64(time.Since(start)) / float64(time.Millisecond)
}
