<?php

use App\Http\Controllers\Api\AutofixArtifactController;
use App\Http\Controllers\Api\AutofixEventController;
use App\Http\Controllers\Api\EnvelopeIngestController;
use App\Http\Controllers\Api\LogIngestController;
use App\Http\Controllers\Api\OtlpLogController;
use App\Http\Controllers\Api\OtlpMetricController;
use App\Http\Controllers\Api\OtlpTraceController;
use App\Http\Controllers\Api\ProbeConfigController;
use App\Http\Controllers\Api\ProbeMetricController;
use App\Http\Controllers\Api\TraefikStatusDomainsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['project.api-key', 'throttle:ingest'])->prefix('v1')->group(function () {
    Route::post('logs', [OtlpLogController::class, 'store'])->name('api.v1.logs.store');
    Route::post('ingest', [LogIngestController::class, 'store'])->name('api.v1.ingest.store');

    /*
     * OTLP/HTTP only, on the path the spec gives it. Collectors default to gRPC
     * on 4317, which this application deliberately does not speak — see
     * resources/docs/ingestion/traces.md, because the failure otherwise looks
     * like Bilis being down rather than a protocol mismatch.
     */
    Route::post('traces', [OtlpTraceController::class, 'store'])->name('api.v1.traces.store');
    Route::post('metrics', [OtlpMetricController::class, 'store'])->name('api.v1.metrics.store');
});

/*
 * Uptime probes (`probe/`, specs/uptime.md). Authenticated by a probe token
 * from `uptime.probes`, never a project key, and outside the per-key ingest
 * throttle: a probe is ours, and its volume is the sum of every customer's
 * checks. The results endpoint is the one place a row's ProjectId comes from
 * the app database (the check its target belongs to) rather than from a key.
 */
Route::middleware('probe.token')->prefix('v1/probe')->group(function () {
    Route::get('config', ProbeConfigController::class)->name('api.v1.probe.config');
    Route::post('metrics', [ProbeMetricController::class, 'store'])->name('api.v1.probe.metrics');
});

/*
 * Ingest for error reporting clients configured with a DSN.
 *
 * These paths are the wire protocol's, not ours: a client builds them from its
 * DSN and has no setting that would point it at `/api/v1`. The `{dsnProjectId}`
 * segment is the DSN's own project id and is ignored — the project is the one
 * the public key belongs to (SCHEMA.md R2) — but it has to be matched, and it
 * is pinned to digits so these routes can never shadow a versioned one.
 */
Route::middleware(['envelope.cors', 'project.public-key', 'throttle:ingest'])->group(function () {
    Route::post('{dsnProjectId}/envelope', [EnvelopeIngestController::class, 'envelope'])
        ->whereNumber('dsnProjectId')
        ->name('api.envelope.store');

    Route::post('{dsnProjectId}/store', [EnvelopeIngestController::class, 'store'])
        ->whereNumber('dsnProjectId')
        ->name('api.events.store');
});

/*
 * The preflight a browser sends before the POST above. It carries no
 * credentials and no body — only the key in the query string, which is why it
 * runs without the key middleware and without the throttle: a preflight the
 * limiter rejected would fail the request it is asking permission for.
 */
Route::middleware('envelope.cors')->group(function () {
    Route::options('{dsnProjectId}/{ingestPath}', [EnvelopeIngestController::class, 'preflight'])
        ->whereNumber('dsnProjectId')
        ->whereIn('ingestPath', ['envelope', 'store'])
        ->name('api.envelope.preflight');
});

/*
 * Ayos calling home. Not a public API and not versioned with one: the only
 * clients are the container runs Bilis starts, each authenticated by an
 * Ed25519 signature made with the key minted for that one run rather than by a
 * project API key or a secret shared between the two services.
 *
 * Both routes are inbound-only by necessity. A run has no HTTP surface of its
 * own, so everything it has to say, it says here.
 */
Route::middleware('ayos.signature')->prefix('internal/autofix')->group(function () {
    Route::post('artifacts', [AutofixArtifactController::class, 'store'])->name('api.internal.autofix.artifacts');
    Route::post('events', [AutofixEventController::class, 'store'])->name('api.internal.autofix.events');
});

/*
 * Traefik's HTTP provider, asking which customer domains to route to the
 * status pages (specs/status-pages.md, "Custom domains"). Bearer token from
 * `status_pages.domains.traefik.token`; 404 while the feature is off.
 */
Route::get('internal/traefik/status-domains', TraefikStatusDomainsController::class)->name('api.internal.traefik.status-domains');
