<?php

namespace App\Services\Uptime;

/**
 * One configured probe (`uptime.probes`): who it is, which region it votes
 * for, and which slice of the targets it runs. A region may hold several
 * probes, each with its own shard of the targets.
 */
final readonly class UptimeProbe
{
    public function __construct(
        public string $name,
        public string $region,
        public int $shard,
        public int $shards,
        public string $tokenHash,
    ) {}

    /**
     * Whether a target belongs to this probe's shard.
     */
    public function runs(string $targetKey): bool
    {
        return $this->shards <= 1 || crc32($targetKey) % $this->shards === $this->shard;
    }
}
