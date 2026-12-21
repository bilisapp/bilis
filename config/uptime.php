<?php

/*
|--------------------------------------------------------------------------
| Uptime Monitoring
|--------------------------------------------------------------------------
|
| HTTP(S) checks run by Bilis's own probes (`probe/`, the `bilis-probe` Go
| binary) from several regions, judged here by a quorum of regions and turned
| into incidents and alert events. Spec: specs/uptime.md.
|
| A probe is configured by one line in BILIS_UPTIME_PROBES, comma separated:
|
|     name:region:shard:shards:sha256-of-token
|
| `php artisan uptime:probe-token {name} {region}` mints a token and prints
| the line. Only the hash is stored here; the plaintext lives in the probe's
| own environment. A self-hosted Bilis with no probes configured simply has
| no remote checks — every check stays "unknown".
|
*/

return [

    /*
     * The evaluator's switch. Off: no state changes, no incidents, no events;
     * probes still receive their targets and results are still stored.
     */
    'enabled' => (bool) env('BILIS_UPTIME_ENABLED', true),

    /*
     * Every probe allowed to fetch targets and report results. A malformed
     * entry is dropped here; a name used twice keeps its first entry only
     * (`UptimeProbes::all()`), because names key what a probe last said.
     */
    'probes' => array_values(array_filter(array_map(
        static function (string $line): ?array {
            $parts = array_map('trim', explode(':', $line));

            if (count($parts) !== 5 || $parts[0] === '' || $parts[1] === '' || preg_match('/^[0-9a-f]{64}\z/i', $parts[4]) !== 1) {
                return null;
            }

            return [
                'name' => $parts[0],
                'region' => $parts[1],
                'shard' => max(0, (int) $parts[2]),
                'shards' => max(1, (int) $parts[3]),
                'token_hash' => strtolower($parts[4]),
            ];
        },
        array_filter(explode(',', (string) env('BILIS_UPTIME_PROBES', ''))),
    ))),

    /*
     * How many regions must fail, twice in a row, before a check is down.
     * Capped at the number of regions configured, so one region still works
     * (and the UI labels every verdict "single region").
     */
    'min_regions' => (int) env('BILIS_UPTIME_MIN_REGIONS', 2),

    /*
     * URLs every probe also checks on every run. When a region's canaries
     * failed in a minute, its votes for that minute are discarded: the probe's
     * own network was the problem, not the sites it watches.
     */
    'canaries' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'BILIS_UPTIME_CANARIES',
        'https://www.google.com/generate_204,https://www.cloudflare.com/cdn-cgi/trace',
    ))))),

    /*
     * The intervals a check may run at, in seconds.
     */
    'intervals' => [60, 300],

    /*
     * The whole run, connect to last body byte, in seconds.
     */
    'timeout' => (int) env('BILIS_UPTIME_TIMEOUT', 10),

    /*
     * How often a probe asks for its targets, in seconds.
     */
    'poll_interval' => (int) env('BILIS_UPTIME_POLL_INTERVAL', 60),

    /*
     * Days before a certificate expires at which an `uptime_tls_expiring`
     * event is recorded, once per threshold per certificate.
     */
    'tls_thresholds_days' => [14, 3],

    /*
     * How many checks' runs the evaluator reads from ClickHouse at once.
     * Unset, it is sized so one read stays at half the row limit across every
     * region (50,000 checks with two regions). Lower it if the read is slow.
     */
    'checks_per_read' => env('BILIS_UPTIME_CHECKS_PER_READ'),

    /*
     * A region that has not reported for this many seconds is shown as
     * silent on the Uptime page (its votes already abstain on their own).
     */
    'probe_silent_after' => 180,

];
