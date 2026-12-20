// Package config holds the probe's view of what Bilis wants checked and the
// client that fetches it from GET /api/v1/probe/config.
package config

import (
	"net/url"
	"strings"
	"time"
)

const (
	// DefaultPollInterval is used when Bilis does not name one.
	DefaultPollInterval = 60 * time.Second
	// MinPollInterval and MaxPollInterval clamp the server's poll_interval.
	MinPollInterval = 15 * time.Second
	MaxPollInterval = 600 * time.Second

	// MinTargetInterval is the shortest interval a target may run at, in seconds.
	MinTargetInterval = 30
	// DefaultTimeout is a target's timeout when none is given, in seconds.
	DefaultTimeout = 10
)

// Config is the body of a 200 from the config endpoint. Unknown fields are ignored.
type Config struct {
	Probe        Probe    `json:"probe"`
	PollInterval int      `json:"poll_interval"`
	Targets      []Target `json:"targets"`
}

// Probe describes this probe as Bilis knows it. Shard and Shards are
// informational: Bilis already sends only this probe's share of targets.
type Probe struct {
	Name   string `json:"name"`
	Region string `json:"region"`
	Shard  int    `json:"shard"`
	Shards int    `json:"shards"`
}

// Target is one HTTP(S) check. Key is opaque and changes whenever any other
// field changes, so the scheduler diffs by key alone.
type Target struct {
	Key             string            `json:"key"`
	URL             string            `json:"url"`
	Method          string            `json:"method"`
	Headers         map[string]string `json:"headers"`
	Body            string            `json:"body"`
	Interval        int               `json:"interval"`
	Timeout         int               `json:"timeout"`
	FollowRedirects bool              `json:"follow_redirects"`
	Canary          bool              `json:"canary"`
	Validations     []Validation      `json:"validations"`
}

// Validation is one body assertion. Value is always a string; Path is used by json_path.
type Validation struct {
	Type  string `json:"type"`
	Value string `json:"value"`
	Path  string `json:"path,omitempty"`
}

// IntervalDuration is the target's interval as a duration.
func (t Target) IntervalDuration() time.Duration {
	return time.Duration(t.Interval) * time.Second
}

// TimeoutDuration is the target's whole-run timeout as a duration.
func (t Target) TimeoutDuration() time.Duration {
	return time.Duration(t.Timeout) * time.Second
}

// Poll is the clamped poll interval.
func (c *Config) Poll() time.Duration {
	if c.PollInterval <= 0 {
		return DefaultPollInterval
	}

	d := time.Duration(c.PollInterval) * time.Second

	return min(max(d, MinPollInterval), MaxPollInterval)
}

// Normalize fills defaults, clamps intervals and drops targets that cannot be
// run (no key, not an http(s) URL) or repeat a key. It returns how many were dropped.
func (c *Config) Normalize() int {
	seen := make(map[string]bool, len(c.Targets))
	kept := c.Targets[:0]
	dropped := 0

	for _, t := range c.Targets {
		if t.Key == "" || seen[t.Key] || !validURL(t.URL) {
			dropped++

			continue
		}

		seen[t.Key] = true

		t.Method = strings.ToUpper(strings.TrimSpace(t.Method))
		if t.Method == "" {
			t.Method = "GET"
		}

		if t.Interval < MinTargetInterval {
			t.Interval = MinTargetInterval
		}

		if t.Timeout <= 0 {
			t.Timeout = DefaultTimeout
		}

		if t.Timeout > t.Interval {
			t.Timeout = t.Interval
		}

		kept = append(kept, t)
	}

	c.Targets = kept

	return dropped
}

func validURL(raw string) bool {
	u, err := url.Parse(raw)
	if err != nil {
		return false
	}

	return (u.Scheme == "http" || u.Scheme == "https") && u.Host != ""
}
