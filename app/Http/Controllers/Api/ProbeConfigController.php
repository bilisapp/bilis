<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateProbeToken;
use App\Services\Uptime\ProbeTargets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `GET /api/v1/probe/config`: the targets one probe runs (specs/uptime.md,
 * "Probe config"). The probe polls it every minute with the last ETag and
 * gets a 304 until a check changes — decided from {@see ProbeTargets::version()},
 * one aggregate query, without building the document.
 */
class ProbeConfigController extends Controller
{
    public function __invoke(Request $request, ProbeTargets $targets): JsonResponse|Response
    {
        $probe = AuthenticateProbeToken::probe($request);

        abort_if($probe === null, 401);

        $version = $targets->version($probe);
        $sent = array_map('trim', explode(',', (string) $request->header('If-None-Match', '')));
        $headers = ['ETag' => $version['etag'], 'Cache-Control' => 'no-store'];

        // The common poll: nothing changed, answered from one aggregate query.
        if ($version['settled'] && in_array($version['etag'], $sent, true)) {
            return response()->noContent(304, $headers);
        }

        $document = $targets->forProbe($probe);

        // Too soon after an edit to trust the version: tag by content, so the
        // next poll builds again and only then adopts the version tag.
        if (! $version['settled']) {
            $body = (string) json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $headers['ETag'] = '"'.hash('sha256', $body).'"';

            if (in_array($headers['ETag'], $sent, true)) {
                return response()->noContent(304, $headers);
            }
        }

        return new JsonResponse($document, 200, $headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
