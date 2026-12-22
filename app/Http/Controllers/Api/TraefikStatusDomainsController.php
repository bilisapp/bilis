<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StatusPages\Domains\DomainSettings;
use App\Services\StatusPages\Domains\TraefikConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What Traefik's HTTP provider polls. Any answer but a 200 makes Traefik keep
 * its last configuration, so a failure here never drops a working domain.
 */
class TraefikStatusDomainsController extends Controller
{
    public function __invoke(Request $request, TraefikConfiguration $configuration): JsonResponse
    {
        abort_unless(DomainSettings::enabled(), 404);
        abort_unless(hash_equals(DomainSettings::string('traefik.token'), (string) $request->bearerToken()), 401);

        // Traefik parses this as YAML, where JSON's optional `\/` is an error.
        return new JsonResponse($configuration->build(), options: JSON_UNESCAPED_SLASHES);
    }
}
