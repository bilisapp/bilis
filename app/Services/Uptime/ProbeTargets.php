<?php

namespace App\Services\Uptime;

use App\Models\UptimeCheck;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Carbon;

/**
 * What one probe is told to run (`GET /api/v1/probe/config`): the unique
 * targets of every enabled check in its shard, plus the canaries.
 *
 * Checks sharing a `target_key` are the same request, so the probe receives
 * it once; ingest fans the result out again ({@see ProbeResultFanOut}). The
 * response is deterministic (sorted by key) so its ETag only moves when a
 * target does.
 *
 * @phpstan-type Target array{key: string, url: string, method: string, headers: object, body: string, interval: int, timeout: int, follow_redirects: bool, canary: bool, validations: list<array{type: string, value: string, path?: string}>}
 */
class ProbeTargets
{
    /**
     * The prefix every canary key carries, so ingest can tell one from a
     * check's target without a lookup.
     */
    public const CANARY_PREFIX = 'canary-';

    /**
     * How long after the newest edit the cheap version is not trusted:
     * `updated_at` has one-second resolution, so a second edit inside the
     * same second as a poll would otherwise never be noticed.
     */
    private const SETTLE_SECONDS = 5;

    public function __construct(private readonly Repository $config) {}

    /**
     * A cheap fingerprint of everything {@see forProbe()} is built from, so a
     * probe's poll is answered `304` from one aggregate query instead of
     * loading and decrypting every check every minute.
     *
     * It moves when any check is added, removed, edited, paused or resumed
     * (`updated_at` — which verdicts deliberately do not touch), or when the
     * probe's own settings or the canaries do. `settled` is false while the
     * newest edit is too recent to trust the fingerprint; the caller then
     * builds the document and tags it by its content instead.
     *
     * @return array{etag: string, settled: bool}
     */
    public function version(UptimeProbe $probe): array
    {
        $row = UptimeCheck::query()
            ->toBase()
            ->selectRaw('count(*) as checks, sum(case when enabled then 1 else 0 end) as enabled, max(id) as newest, max(updated_at) as changed')
            ->first();

        $changed = is_string($row?->changed) ? $row->changed : '';
        $changedAt = $changed === '' ? null : Carbon::parse($changed, 'UTC');

        return [
            'etag' => '"v2-'.hash('sha256', (string) json_encode([
                (int) ($row->checks ?? 0), (int) ($row->enabled ?? 0), (int) ($row->newest ?? 0), $changed,
                $probe->name, $probe->region, $probe->shard, $probe->shards,
                $this->config->get('uptime.timeout'), $this->config->get('uptime.poll_interval'), $this->config->get('uptime.canaries'),
            ])).'"',
            'settled' => $changedAt === null || $changedAt->lt(Carbon::now('UTC')->subSeconds(self::SETTLE_SECONDS)),
        ];
    }

    /**
     * The probe's whole configuration document.
     *
     * @return array{probe: array{name: string, region: string, shard: int, shards: int}, poll_interval: int, targets: list<Target>}
     */
    public function forProbe(UptimeProbe $probe): array
    {
        $timeout = max(1, (int) $this->config->get('uptime.timeout', 10));
        $targets = [];

        UptimeCheck::query()
            ->where('enabled', true)
            ->orderBy('id')
            ->select(['id', 'target_key', 'url', 'method', 'headers', 'body', 'validations', 'interval', 'follow_redirects'])
            ->chunkById(1000, function ($checks) use ($probe, $timeout, &$targets): void {
                foreach ($checks as $check) {
                    /** @var UptimeCheck $check */
                    if (isset($targets[$check->target_key]) || ! $probe->runs($check->target_key)) {
                        continue;
                    }

                    $targets[$check->target_key] = [
                        'key' => $check->target_key,
                        'url' => $check->url,
                        'method' => $check->method,
                        // An object, or no headers would encode as `[]`, which the
                        // probe's Go map refuses along with the whole document.
                        'headers' => (object) array_map('strval', $check->headers ?? []),
                        'body' => (string) $check->body,
                        'interval' => $check->interval,
                        'timeout' => $timeout,
                        'follow_redirects' => $check->follow_redirects,
                        'canary' => false,
                        'validations' => $check->validations,
                    ];
                }
            });

        ksort($targets, SORT_STRING);

        return [
            'probe' => [
                'name' => $probe->name,
                'region' => $probe->region,
                'shard' => $probe->shard,
                'shards' => $probe->shards,
            ],
            'poll_interval' => max(15, (int) $this->config->get('uptime.poll_interval', 60)),
            'targets' => [...$this->canaries($timeout), ...array_values($targets)],
        ];
    }

    /**
     * The canary targets, every minute, on every probe.
     *
     * @return list<Target>
     */
    public function canaries(int $timeout): array
    {
        $urls = $this->config->get('uptime.canaries', []);

        return array_map(fn (string $url): array => [
            'key' => self::canaryKey($url),
            'url' => $url,
            'method' => 'GET',
            'headers' => (object) [],
            'body' => '',
            'interval' => 60,
            'timeout' => $timeout,
            'follow_redirects' => true,
            'canary' => true,
            'validations' => [],
        ], array_values(array_filter(is_array($urls) ? $urls : [], is_string(...))));
    }

    /**
     * A canary's key: stable for its URL, and recognisable by its prefix.
     */
    public static function canaryKey(string $url): string
    {
        return self::CANARY_PREFIX.substr(hash('sha256', $url), 0, 16);
    }
}
