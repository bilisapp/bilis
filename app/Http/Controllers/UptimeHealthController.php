<?php

namespace App\Http\Controllers;

use App\Services\Uptime\ProbeStatus;
use App\Services\Uptime\UptimeHeartbeat;
use App\Services\Uptime\UptimeProbes;
use Illuminate\Http\JsonResponse;

/**
 * `GET /health/uptime` — is uptime monitoring itself working?
 *
 * For an external check, like `/health/alerting`: no auth, no session, and
 * nothing in the answer but counts. 503 when the evaluator has not ticked in
 * three minutes (`stale`/`missing`) or when fewer regions are reporting than
 * a verdict needs (`blind`) — the two ways every check can sit on a stale
 * "up" without anyone being told.
 */
class UptimeHealthController extends Controller
{
    public function __invoke(UptimeHeartbeat $heartbeat, UptimeProbes $probes, ProbeStatus $status): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store'];

        if (config('uptime.enabled') !== true) {
            return response()->json(['status' => 'disabled'], 200, $headers);
        }

        $now = now()->getTimestamp();
        $silentAfter = (int) config('uptime.probe_silent_after', 180);
        $reporting = [];
        $silentProbes = 0;

        foreach ($probes->all() as $probe) {
            $seen = $status->lastSeen($probe->name);

            if ($seen !== null && $now - $seen <= $silentAfter) {
                $reporting[$probe->region] = true;
            } else {
                $silentProbes++;
            }
        }

        $beat = $heartbeat->last();
        $lag = $beat === null ? null : max(0, $now - $beat['at']);
        $regions = count($probes->regions());

        $state = match (true) {
            $beat === null => 'missing',
            $lag > UptimeHeartbeat::MAX_AGE_SECONDS => 'stale',
            $regions > 0 && count($reporting) < $probes->quorum() => 'blind',
            default => 'ok',
        };

        return response()->json([
            'status' => $state,
            'lag' => $lag,
            'unread_checks' => $beat['unread'] ?? null,
            'regions' => $regions,
            'regions_reporting' => count($reporting),
            'silent_probes' => $silentProbes,
            'uncovered_regions' => count($probes->coverageProblems()),
        ], $state === 'ok' ? 200 : 503, $headers);
    }
}
