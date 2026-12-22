# bilis-probe

A small uptime probe for [Bilis](https://bilis.app). It asks Bilis which HTTP(S) targets to watch, runs each one on
its interval forever, and reports every run back as OTLP/JSON metrics. Dumb probe, smart centre: the probe reports
the facts of each run (status, duration, failure cause, certificate expiry) and never decides whether a check is up
overall. It never retries inside a run.

A single static binary, standard library only, no cgo. Runs as a container, a systemd service or a bare binary.

## Configuration

Every setting is an environment variable; a flag of the same meaning overrides it.

| Env var | Flag | Default | Meaning |
| --- | --- | --- | --- |
| `BILIS_URL` | `-url` | required | Bilis base URL, e.g. `https://bilis.app` |
| `BILIS_PROBE_TOKEN` | `-token` | required | Probe token, sent as `Authorization: Bearer …`. Prefer the env var: flags show in `ps`. |
| `BILIS_PROBE_CONCURRENCY` | `-concurrency` | `256` | Max checks in flight |
| `BILIS_PROBE_ALLOW_PRIVATE` | `-allow-private` | `false` | Allow loopback, private (RFC 1918, `fc00::/7`), link-local (incl. `169.254.169.254`), CGNAT, local-use NAT64 (`64:ff9b:1::/48`), multicast and unspecified addresses. Judged at dial time on the resolved IP, so redirects and DNS rebinding are covered. A refused run is reported as a transport failure `address not allowed`. |
| `BILIS_PROBE_HEALTH_ADDR` | `-health-addr` | off | Serve `GET /healthz`, e.g. `:8080`. 200 with JSON (last config sync, targets, last flush, buffered runs, skipped runs); 503 when there was no successful config sync for three poll intervals (at least 5 minutes). |
| `BILIS_PROBE_LOG_FORMAT` | `-log-format` | text | `json` for JSON logs on stderr |

`bilis-probe -version` prints the version. The token and request headers are never logged.

## Run it

**Docker**

```sh
docker run -d --name bilis-probe --restart unless-stopped \
  -e BILIS_URL=https://bilis.app -e BILIS_PROBE_TOKEN=… \
  -e BILIS_PROBE_HEALTH_ADDR=:8080 -p 127.0.0.1:8080:8080 \
  ghcr.io/bilisapp/bilis-probe:latest
```

The image is built for amd64 and arm64 by `.github/workflows/probe-image.yml`: `latest` and `sha-<commit>` from
`main`, and `1.2.3` and `1.2` from a `probe-v1.2.3` git tag. To build it yourself: `docker build -t bilis-probe .`

**cloud-init (a new Ubuntu server)**

Mint a token with `php artisan uptime:probe-token eu-1 eu-west` on Bilis and add the entry it prints to
`BILIS_UPTIME_PROBES`. Then set `BILIS_URL` and `BILIS_PROBE_TOKEN` in a copy of
[`deploy/cloud-init.yaml`](deploy/cloud-init.yaml) and paste it as the server's user data. It runs the Docker image
under systemd, closes every inbound port but SSH, and `cloud-init status --wait --long` reports an error if the probe
did not reach Bilis. One token per server. `systemctl restart bilis-probe` updates it.

**systemd**

```sh
make build                                     # dist/bilis-probe-linux-{amd64,arm64}
install -m 0755 dist/bilis-probe-linux-amd64 /usr/local/bin/bilis-probe
install -d -m 0700 /etc/bilis-probe
printf 'BILIS_URL=https://bilis.app\nBILIS_PROBE_TOKEN=…\n' > /etc/bilis-probe/probe.env
chmod 0600 /etc/bilis-probe/probe.env
install -m 0644 deploy/bilis-probe.service /etc/systemd/system/
systemctl daemon-reload && systemctl enable --now bilis-probe
```

The unit runs under `DynamicUser` with a strict sandbox (`ProtectSystem=strict`, no capabilities, `@system-service`
syscalls only).

**Binary**

```sh
BILIS_URL=https://bilis.app BILIS_PROBE_TOKEN=… ./bilis-probe
```

## Develop

```sh
make check   # gofmt -l, go vet, go test -race
make build   # static, trimmed linux/amd64 and linux/arm64 binaries in dist/
```

Without make: `go test ./...`, `go vet ./...`, and
`CGO_ENABLED=0 GOOS=linux GOARCH=arm64 go build -trimpath -ldflags "-s -w -X main.version=1.0.0" -o dist/bilis-probe-linux-arm64 .`

## Wire contract

**Config — `GET {BILIS_URL}/api/v1/probe/config`** with `Authorization: Bearer`, `Accept: application/json`,
`User-Agent: bilis-probe/<version>` and `If-None-Match` once an ETag is known.

- `200`: `{"probe": {"name", "region", "shard", "shards"}, "poll_interval": 60, "targets": [...]}`. Each target has
  `key` (opaque, changes whenever the definition changes), `url`, `method`, `headers`, `body`, `interval` (≥ 30 s),
  `timeout` (default 10 s), `follow_redirects`, `canary` and `validations` (`contains`, `not_contains`, `regex`,
  `json_path` with `path`, `min_size`, `max_size`; values are strings; unknown types are ignored).
- `304`: nothing changed. `401/403`: logged, last good config keeps running, retried with backoff up to 5 min.
  Network error or 5xx: last good config keeps running, retried at the next poll.
- Polled every `poll_interval` (clamped 15–600 s) ±10% jitter. Targets are diffed by `key` and hot-reloaded: removed
  keys stop, new keys start, unchanged keys keep their schedule.

**Scheduling.** A target runs when `unix_time % interval == fnv1a64(key) % interval`, so load spreads evenly and the
schedule survives restarts and clock jumps in either direction. A key never has two runs in flight (the later one is skipped); a run that cannot get a
concurrency slot within half an interval is skipped. Skips are counted and logged every minute.

**A run.** One request, no keep-alive, TLS verified, redirects followed up to 10 when asked, the whole run (body
included) bounded by the target's timeout. When a validation reads the body it is kept up to 5 MiB, and it is read up to 32 MiB in all; a larger body stops being downloaded there and
its size is reported as 32 MiB.
Outcome: `up`, or `down` with cause `transport` (DNS, connect, TLS, timeout, address not allowed, too many redirects;
no status code), `status` (not 2xx/3xx, `HTTP 503`) or `validation` (first failing type, e.g.
`body does not contain "ok"`). `json_path` needs the body to be one JSON document; it compares a scalar by its exact
text and an object or array as JSON (spacing and key order do not matter). Error messages never contain the URL or a header value.

**Report — `POST {BILIS_URL}/api/v1/probe/metrics`**, OTLP/HTTP JSON, gzipped, Bearer token. Runs are buffered and
flushed every 10 s or at 1,000 runs (buffer capped at 100,000, oldest dropped with a warning). 429, 5xx and network
errors retry the same batch with exponential backoff honouring `Retry-After` (cap 60 s); other 4xx drop the batch and log
the start of the response.
A `partialSuccess` in the response is logged as a warning. SIGTERM/SIGINT flushes before exit (10 s budget).

One resource (`service.name=uptime`, `service.version`, `probe.name`), scope `bilis-probe`, two gauges:

- `httpcheck.duration` (ms, `asDouble`) — exactly one point per run, at the run's scheduled start. Attributes
  `uptime.target`, `http.url`, `http.method`, `http.status_code` (int, absent on transport failures),
  `uptime.result`; on down runs also `uptime.cause`, `error.message` and, for validations, `validation.type`.
- `httpcheck.tls.cert_remaining` (s, `asInt`) — the leaf certificate's seconds until `NotAfter`, when the final
  connection was TLS. Attributes `uptime.target`, `http.url`.
