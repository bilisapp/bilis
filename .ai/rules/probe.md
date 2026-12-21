---
paths:
  - 'probe/**'
---

# Probe

## bilis-probe is stdlib-only Go and a dumb probe
`probe/` is the uptime probe (replaced the otelcol `--probe` plan on 2026-12-18, specs/uptime.md "Why a Go probe"). Standard library only — no third-party modules. It only runs requests and reports each run's facts (one `httpcheck.duration` point per run with `uptime.target`/`uptime.result`/`uptime.cause`, plus `httpcheck.tls.cert_remaining`); the up/down verdict across regions is made in Bilis. Targets hot-reload by key diff (never restart), each runs at offset `fnv1a64(key) % interval` (FNV-1a, 64-bit), concurrency is bounded, and private/loopback/link-local/CGNAT addresses are refused at dial time unless `BILIS_PROBE_ALLOW_PRIVATE`. The wire contract must stay in step with `ProbeTargets` and `ProbeResultFanOut`. Run `go test ./... && go vet ./...` in `probe/`.
