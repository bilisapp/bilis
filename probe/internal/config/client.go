package config

import (
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"strings"
	"sync"
)

// maxConfigBody caps the config response we are willing to read.
const maxConfigBody = 32 << 20

// StatusError is a non-2xx, non-304 answer from the config endpoint.
type StatusError struct {
	Code int
}

func (e *StatusError) Error() string {
	return fmt.Sprintf("config endpoint answered HTTP %d", e.Code)
}

// Unauthorized reports a 401 or 403: the token is wrong or revoked.
func (e *StatusError) Unauthorized() bool {
	return e.Code == http.StatusUnauthorized || e.Code == http.StatusForbidden
}

// Client fetches the probe config, remembering the last ETag so an unchanged
// config costs a 304.
type Client struct {
	endpoint  string
	token     string
	userAgent string
	http      *http.Client

	mu   sync.Mutex
	etag string
}

// NewClient builds a client for {baseURL}/api/v1/probe/config.
func NewClient(baseURL, token, version string, hc *http.Client) *Client {
	return &Client{
		endpoint:  strings.TrimRight(baseURL, "/") + "/api/v1/probe/config",
		token:     token,
		userAgent: "bilis-probe/" + version,
		http:      hc,
	}
}

// Fetch asks for the config. It returns (nil, nil) on 304 Not Modified.
func (c *Client) Fetch(ctx context.Context) (*Config, error) {
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, c.endpoint, nil)
	if err != nil {
		return nil, err
	}

	req.Header.Set("Authorization", "Bearer "+c.token)
	req.Header.Set("Accept", "application/json")
	req.Header.Set("User-Agent", c.userAgent)

	c.mu.Lock()
	if c.etag != "" {
		req.Header.Set("If-None-Match", c.etag)
	}
	c.mu.Unlock()

	resp, err := c.http.Do(req)
	if err != nil {
		return nil, err
	}

	defer func() {
		_, _ = io.Copy(io.Discard, io.LimitReader(resp.Body, 64<<10))
		_ = resp.Body.Close()
	}()

	switch {
	case resp.StatusCode == http.StatusNotModified:
		return nil, nil
	case resp.StatusCode < 200 || resp.StatusCode > 299:
		return nil, &StatusError{Code: resp.StatusCode}
	}

	var cfg Config
	if err := json.NewDecoder(io.LimitReader(resp.Body, maxConfigBody)).Decode(&cfg); err != nil {
		return nil, fmt.Errorf("decode config: %w", err)
	}

	c.mu.Lock()
	c.etag = resp.Header.Get("ETag")
	c.mu.Unlock()

	return &cfg, nil
}
