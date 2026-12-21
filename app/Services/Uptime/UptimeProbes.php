<?php

namespace App\Services\Uptime;

use Illuminate\Contracts\Config\Repository;

/**
 * The probes configured in `uptime.probes`, and the quorum they make.
 *
 * A probe authenticates with a token whose sha256 is in the config, compared
 * in constant time. It is never a project API key: those are looked up in the
 * database and carry a `bilis_` prefix; a probe token is neither.
 */
class UptimeProbes
{
    public function __construct(private readonly Repository $config) {}

    /**
     * Every configured probe, one per name: `ProbeStatus` keys what a probe
     * last said by its name, so a second probe under the same one would make
     * the other look alive. The first entry wins and the rest cannot
     * authenticate; {@see coverageProblems()} says so.
     *
     * @return list<UptimeProbe>
     */
    public function all(): array
    {
        $probes = [];

        foreach ($this->entries() as $probe) {
            $probes[$probe->name] ??= $probe;
        }

        return array_values($probes);
    }

    /**
     * Every well-formed entry in the config, repeated names included.
     *
     * @return list<UptimeProbe>
     */
    private function entries(): array
    {
        $probes = $this->config->get('uptime.probes', []);

        if (! is_array($probes)) {
            return [];
        }

        $configured = [];

        foreach ($probes as $probe) {
            if (! is_array($probe) || ! is_string($probe['name'] ?? null) || ! is_string($probe['region'] ?? null) || ! is_string($probe['token_hash'] ?? null)) {
                continue;
            }

            $configured[] = new UptimeProbe(
                name: $probe['name'],
                region: $probe['region'],
                shard: (int) ($probe['shard'] ?? 0),
                shards: max(1, (int) ($probe['shards'] ?? 1)),
                tokenHash: strtolower($probe['token_hash']),
            );
        }

        return $configured;
    }

    /**
     * The probe a plaintext token belongs to, if any.
     */
    public function findByToken(string $token): ?UptimeProbe
    {
        if ($token === '') {
            return null;
        }

        $hash = hash('sha256', $token);
        $found = null;

        foreach ($this->all() as $probe) {
            if (hash_equals($probe->tokenHash, $hash)) {
                $found = $probe;
            }
        }

        return $found;
    }

    /**
     * The distinct regions, sorted.
     *
     * @return list<string>
     */
    public function regions(): array
    {
        $regions = array_values(array_unique(array_map(fn (UptimeProbe $probe): string => $probe->region, $this->all())));
        sort($regions);

        return $regions;
    }

    /**
     * Regions whose probes do not cover every target: an entry ignored for
     * repeating another probe's name, probes disagreeing on the shard count,
     * or a shard no probe runs. Targets in an uncovered
     * shard are never checked from that region, silently — it just abstains.
     *
     * @return array<string, string> region => what is wrong
     */
    public function coverageProblems(): array
    {
        $byRegion = [];

        foreach ($this->all() as $probe) {
            $byRegion[$probe->region][] = $probe;
        }

        $problems = [];
        $names = [];

        foreach ($this->entries() as $entry) {
            if (isset($names[$entry->name])) {
                $problems[$entry->region] = "the probe name {$entry->name} is used more than once, and only its first entry counts";
            }

            $names[$entry->name] = true;
        }

        foreach ($byRegion as $region => $probes) {
            if (isset($problems[$region])) {
                continue;
            }

            $counts = array_values(array_unique(array_map(fn (UptimeProbe $probe): int => $probe->shards, $probes)));

            if (count($counts) > 1) {
                $problems[$region] = 'its probes disagree on the number of shards ('.implode(', ', $counts).')';

                continue;
            }

            $missing = array_diff(range(0, $counts[0] - 1), array_map(fn (UptimeProbe $probe): int => $probe->shard, $probes));

            if ($missing !== []) {
                $problems[$region] = 'no probe runs shard '.implode(', ', $missing).' of '.$counts[0];
            }
        }

        ksort($problems);

        return $problems;
    }

    /**
     * How many regions must agree a check is down: `uptime.min_regions`,
     * capped at the regions there are, and at least one.
     */
    public function quorum(): int
    {
        $regions = count($this->regions());

        return max(1, min((int) $this->config->get('uptime.min_regions', 2), max(1, $regions)));
    }

    /**
     * Whether every verdict rests on one region.
     */
    public function singleRegion(): bool
    {
        return count($this->regions()) <= 1;
    }
}
