<?php

namespace App\Services\Uptime;

use App\Enums\UptimeCause;
use App\Enums\UptimeState;

/**
 * What {@see UptimeStateMachine} decided about one check on one tick.
 */
final readonly class UptimeVerdict
{
    /**
     * @param  list<string>  $failingRegions  regions whose latest run failed, sorted
     * @param  list<string>  $votingRegions  regions with a fresh run that counted, sorted
     * @param  int|null  $failingSince  unix time of the earliest failed run among the regions that failed twice — when the outage was first observed
     */
    public function __construct(
        public UptimeState $state,
        public array $failingRegions,
        public array $votingRegions,
        public ?UptimeCause $cause = null,
        public ?int $statusCode = null,
        public ?string $error = null,
        public ?float $responseMs = null,
        public ?int $lastRunAt = null,
        public ?int $failingSince = null,
    ) {}
}
