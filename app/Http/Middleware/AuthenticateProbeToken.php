<?php

namespace App\Http\Middleware;

use App\Services\Uptime\UptimeProbe;
use App\Services\Uptime\UptimeProbes;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an uptime probe by its bearer token against `uptime.probes`
 * (sha256 only, compared in constant time).
 *
 * Deliberately separate from {@see AuthenticateProjectApiKey}: a probe token
 * resolves to a probe — a region and a shard — never to a project, and a
 * project key presented here is refused like any other unknown token.
 */
class AuthenticateProbeToken
{
    public const PROBE_ATTRIBUTE = 'uptime_probe';

    public function __construct(private readonly UptimeProbes $probes) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        $probe = $this->probes->findByToken($token);

        if ($probe === null) {
            return new JsonResponse(['message' => 'Probe token invalid.'], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set(self::PROBE_ATTRIBUTE, $probe);

        return $next($request);
    }

    /**
     * The probe resolved for the given request, if any.
     */
    public static function probe(Request $request): ?UptimeProbe
    {
        $probe = $request->attributes->get(self::PROBE_ATTRIBUTE);

        return $probe instanceof UptimeProbe ? $probe : null;
    }
}
