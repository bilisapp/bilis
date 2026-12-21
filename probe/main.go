// Command bilis-probe is a small uptime probe: it polls Bilis for the HTTP(S)
// targets it should watch, runs each on its interval and reports every run
// back as OTLP/JSON metrics. It reports facts; Bilis decides up or down.
package main

import (
	"context"
	"encoding/json"
	"errors"
	"flag"
	"fmt"
	"log/slog"
	"net/http"
	"os"
	"os/signal"
	"strconv"
	"strings"
	"sync/atomic"
	"syscall"
	"time"

	"github.com/bilisapp/bilis/probe/internal/check"
	"github.com/bilisapp/bilis/probe/internal/config"
	"github.com/bilisapp/bilis/probe/internal/report"
	"github.com/bilisapp/bilis/probe/internal/scheduler"
)

// version is set at build time: -ldflags "-X main.version=1.2.3".
var version = "dev"

const (
	shutdownBudget   = 10 * time.Second
	minSyncStale     = 5 * time.Minute
	skippedLogPeriod = time.Minute
)

type settings struct {
	url          string
	token        string
	concurrency  int
	allowPrivate bool
	healthAddr   string
	logFormat    string
}

func main() {
	s, err := parseSettings(os.Args[1:], os.Getenv)
	if err != nil {
		fmt.Fprintln(os.Stderr, "bilis-probe:", err)
		os.Exit(2)
	}

	log := newLogger(s.logFormat)

	if err := run(s, log); err != nil {
		log.Error("probe stopped", "error", err.Error())
		os.Exit(1)
	}
}

// parseSettings reads env vars, then lets flags of the same meaning override them.
func parseSettings(args []string, getenv func(string) string) (settings, error) {
	fs := flag.NewFlagSet("bilis-probe", flag.ContinueOnError)

	concurrency, err := envInt(getenv, "BILIS_PROBE_CONCURRENCY", 256)
	if err != nil {
		return settings{}, err
	}

	allowPrivate, err := envBool(getenv, "BILIS_PROBE_ALLOW_PRIVATE", false)
	if err != nil {
		return settings{}, err
	}

	var s settings
	fs.StringVar(&s.url, "url", getenv("BILIS_URL"), "Bilis base URL, e.g. https://bilis.app (BILIS_URL)")
	// No default: the flag package prints defaults in its usage text, which would
	// put the token in the logs on -h or a mistyped flag. The env var is read below.
	fs.StringVar(&s.token, "token", "", "probe token; prefer the env var, flags show in ps (BILIS_PROBE_TOKEN)")
	fs.IntVar(&s.concurrency, "concurrency", concurrency, "max in-flight checks (BILIS_PROBE_CONCURRENCY)")
	fs.BoolVar(&s.allowPrivate, "allow-private", allowPrivate, "allow private, loopback and link-local targets (BILIS_PROBE_ALLOW_PRIVATE)")
	fs.StringVar(&s.healthAddr, "health-addr", getenv("BILIS_PROBE_HEALTH_ADDR"), "serve GET /healthz on this address, e.g. :8080 (BILIS_PROBE_HEALTH_ADDR)")
	fs.StringVar(&s.logFormat, "log-format", getenv("BILIS_PROBE_LOG_FORMAT"), "json or text (BILIS_PROBE_LOG_FORMAT)")
	showVersion := fs.Bool("version", false, "print the version and exit")

	if err := fs.Parse(args); err != nil {
		return settings{}, err
	}

	if *showVersion {
		fmt.Println("bilis-probe", version)
		os.Exit(0)
	}

	if s.token == "" {
		s.token = getenv("BILIS_PROBE_TOKEN")
	}

	s.url = strings.TrimRight(strings.TrimSpace(s.url), "/")

	switch {
	case s.url == "":
		return settings{}, errors.New("BILIS_URL is required")
	case !strings.HasPrefix(s.url, "https://") && !strings.HasPrefix(s.url, "http://"):
		return settings{}, errors.New("BILIS_URL must start with https:// or http://")
	case s.token == "":
		return settings{}, errors.New("BILIS_PROBE_TOKEN is required")
	case s.concurrency < 1:
		return settings{}, errors.New("BILIS_PROBE_CONCURRENCY must be at least 1")
	}

	return s, nil
}

func envInt(getenv func(string) string, key string, def int) (int, error) {
	v := strings.TrimSpace(getenv(key))
	if v == "" {
		return def, nil
	}

	n, err := strconv.Atoi(v)
	if err != nil {
		return 0, fmt.Errorf("%s: %q is not a number", key, v)
	}

	return n, nil
}

func envBool(getenv func(string) string, key string, def bool) (bool, error) {
	v := strings.TrimSpace(getenv(key))
	if v == "" {
		return def, nil
	}

	b, err := strconv.ParseBool(v)
	if err != nil {
		return false, fmt.Errorf("%s: %q is not a boolean", key, v)
	}

	return b, nil
}

func newLogger(format string) *slog.Logger {
	if strings.EqualFold(format, "json") {
		return slog.New(slog.NewJSONHandler(os.Stderr, nil))
	}

	return slog.New(slog.NewTextHandler(os.Stderr, nil))
}

func run(s settings, log *slog.Logger) error {
	ctx, stop := signal.NotifyContext(context.Background(), syscall.SIGINT, syscall.SIGTERM)
	defer stop()

	if strings.HasPrefix(s.url, "http://") {
		log.Warn("BILIS_URL is not https; the probe token travels in clear text")
	}

	if s.allowPrivate {
		log.Warn("private, loopback and link-local targets are allowed")
	}

	apiClient := &http.Client{Timeout: 30 * time.Second}

	reporter := report.New(report.Options{
		BaseURL: s.url, Token: s.token, Version: version, HTTP: apiClient, Log: log,
	})

	runner := check.NewRunner(check.Options{AllowPrivate: s.allowPrivate})
	sched := scheduler.New(scheduler.RealClock, s.concurrency, func(ctx context.Context, t config.Target, at time.Time) {
		if res := runner.Run(ctx, t, at); !res.Aborted {
			reporter.Add(res)
		}
	})

	var lastSync, pollInterval atomic.Int64

	poller := &config.Poller{
		Client: config.NewClient(s.url, s.token, version, apiClient),
		Log:    log,
		OnSync: func(at time.Time) { lastSync.Store(at.UnixNano()) },
		Apply: func(cfg *config.Config) {
			pollInterval.Store(int64(cfg.Poll()))
			reporter.SetProbeName(cfg.Probe.Name)
			added, removed := sched.Apply(cfg.Targets)
			log.Info("config applied", "probe", cfg.Probe.Name, "region", cfg.Probe.Region,
				"targets", sched.Count(), "added", added, "removed", removed, "poll", cfg.Poll().String())
		},
	}

	log.Info("bilis-probe starting", "version", version, "bilis", s.url, "concurrency", s.concurrency)

	reportCtx, stopReporting := context.WithCancel(context.Background())
	reportDone := make(chan struct{})

	go func() {
		reporter.Run(reportCtx)
		close(reportDone)
	}()

	go poller.Run(ctx)
	go logSkipped(ctx, log, sched)

	var health *http.Server
	if s.healthAddr != "" {
		health = &http.Server{
			Addr:              s.healthAddr,
			Handler:           healthHandler(&lastSync, &pollInterval, sched, reporter),
			ReadHeaderTimeout: 5 * time.Second,
		}

		go func() {
			if err := health.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
				log.Error("health server failed", "error", err.Error())
			}
		}()
	}

	<-ctx.Done()
	log.Info("shutting down; flushing buffered runs", "buffered", reporter.Buffered())

	deadline, cancel := context.WithTimeout(context.Background(), shutdownBudget)
	defer cancel()

	// Give in-flight runs half the budget, then abort them (aborted runs are not reported).
	runsDeadline, cancelRuns := context.WithTimeout(deadline, shutdownBudget/2)
	sched.Stop(runsDeadline)
	cancelRuns()

	stopReporting()
	<-reportDone
	reporter.Flush(deadline)

	if health != nil {
		_ = health.Shutdown(deadline)
	}

	if n := reporter.Buffered(); n > 0 {
		log.Warn("shutdown deadline reached; runs not delivered", "lost", n)
	}

	return nil
}

func logSkipped(ctx context.Context, log *slog.Logger, sched *scheduler.Scheduler) {
	ticker := time.NewTicker(skippedLogPeriod)
	defer ticker.Stop()

	var last uint64

	for {
		select {
		case <-ctx.Done():
			return
		case <-ticker.C:
			if now := sched.Skipped(); now > last {
				log.Warn("runs skipped (still in flight, or no free slot within half an interval)",
					"skipped", now-last, "skipped_total", now, "targets", sched.Count())
				last = now
			}
		}
	}
}

type healthStatus struct {
	Status        string     `json:"status"`
	Version       string     `json:"version"`
	LastSync      *time.Time `json:"last_sync"`
	Targets       int        `json:"targets"`
	LastFlush     *time.Time `json:"last_flush"`
	BufferedRuns  int        `json:"buffered_runs"`
	SkippedRuns   uint64     `json:"skipped_runs"`
	SyncStaleSecs int        `json:"sync_stale_after_seconds"`
}

// syncStaleAfter is how old the last config sync may be before /healthz calls
// the probe stale: three polls, so one missed poll is forgiven, and at least 5 minutes.
func syncStaleAfter(poll time.Duration) time.Duration {
	return max(3*poll, minSyncStale)
}

func healthHandler(lastSync, pollInterval *atomic.Int64, sched *scheduler.Scheduler, reporter *report.Reporter) http.Handler {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /healthz", func(w http.ResponseWriter, _ *http.Request) {
		staleAfter := syncStaleAfter(time.Duration(pollInterval.Load()))

		st := healthStatus{
			Status:        "ok",
			Version:       version,
			Targets:       sched.Count(),
			BufferedRuns:  reporter.Buffered(),
			SkippedRuns:   sched.Skipped(),
			SyncStaleSecs: int(staleAfter / time.Second),
		}

		code := http.StatusOK

		if n := lastSync.Load(); n != 0 {
			t := time.Unix(0, n).UTC()
			st.LastSync = &t
		}

		if st.LastSync == nil || time.Since(*st.LastSync) > staleAfter {
			st.Status = "stale"
			code = http.StatusServiceUnavailable
		}

		if f := reporter.LastFlush(); !f.IsZero() {
			f = f.UTC()
			st.LastFlush = &f
		}

		w.Header().Set("Content-Type", "application/json")
		w.Header().Set("Cache-Control", "no-store")
		w.WriteHeader(code)
		_ = json.NewEncoder(w).Encode(st)
	})

	return mux
}
