package config

import (
	"context"
	"errors"
	"log/slog"
	"math/rand/v2"
	"time"
)

const (
	maxAuthBackoff = 5 * time.Minute
	bootRetry      = 15 * time.Second
	fetchTimeout   = 30 * time.Second
)

// Poller fetches the config every poll interval (±10% jitter) and hands every
// changed config to Apply. A failed fetch keeps the last good config running.
type Poller struct {
	Client *Client
	Log    *slog.Logger
	// Apply receives each new, normalized config. Never called for a 304.
	Apply func(*Config)
	// OnSync is called after every successful fetch, 200 or 304.
	OnSync func(time.Time)
}

// Run polls until ctx is cancelled.
func (p *Poller) Run(ctx context.Context) {
	interval := DefaultPollInterval
	authBackoff := time.Duration(0)
	synced := false

	for {
		wait := p.poll(ctx, &interval, &authBackoff, &synced)

		select {
		case <-ctx.Done():
			return
		case <-time.After(jitter(wait)):
		}
	}
}

// poll performs one fetch and returns how long to wait before the next one.
func (p *Poller) poll(ctx context.Context, interval, authBackoff *time.Duration, synced *bool) time.Duration {
	fetchCtx, cancel := context.WithTimeout(ctx, fetchTimeout)
	cfg, err := p.Client.Fetch(fetchCtx)
	cancel()

	if err == nil {
		*authBackoff = 0
		*synced = true

		if p.OnSync != nil {
			p.OnSync(time.Now())
		}

		if cfg != nil {
			if dropped := cfg.Normalize(); dropped > 0 {
				p.Log.Warn("config contained unusable targets", "dropped", dropped)
			}

			*interval = cfg.Poll()
			p.Apply(cfg)
		}

		return *interval
	}

	if ctx.Err() != nil {
		return 0
	}

	var statusErr *StatusError
	if errors.As(err, &statusErr) && statusErr.Unauthorized() {
		*authBackoff = nextAuthBackoff(*authBackoff, *interval)
		p.Log.Error("config rejected the probe token; keeping the last good config",
			"status", statusErr.Code, "retry_in", authBackoff.String())

		return *authBackoff
	}

	p.Log.Warn("config fetch failed; keeping the last good config", "error", err.Error())

	if !*synced {
		return min(*interval, bootRetry)
	}

	return *interval
}

func nextAuthBackoff(current, interval time.Duration) time.Duration {
	if current == 0 {
		return min(interval, maxAuthBackoff)
	}

	return min(current*2, maxAuthBackoff)
}

// jitter spreads d by ±10% so a fleet of probes does not poll in lockstep.
func jitter(d time.Duration) time.Duration {
	if d <= 0 {
		return 0
	}

	spread := float64(d) * 0.1

	return d + time.Duration((rand.Float64()*2-1)*spread)
}
