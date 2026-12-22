<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusPages\StatusPageDomainRequest;
use App\Models\StatusPage;
use App\Services\StatusPages\Domains\DomainSettings;
use App\Services\StatusPages\Domains\DomainVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * A status page's custom domain: add or replace, check now, remove
 * (specs/status-pages.md, "Custom domains").
 */
class StatusPageDomainController extends Controller
{
    public function store(StatusPageDomainRequest $request, string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        $host = (string) $request->validated('host');

        if ($statusPage->domain?->host !== $host) {
            DB::transaction(function () use ($statusPage, $host, $request): void {
                $statusPage->domain()->delete();
                $statusPage->domain()->create([
                    'host' => $host,
                    'token' => Str::lower(Str::random(32)),
                    'next_check_at' => now()->addMinute(),
                    'created_by' => $request->user()?->id,
                ]);
            });
        }

        return back();
    }

    public function check(DomainVerifier $verifier, string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        abort_unless(DomainSettings::enabled(), 404);

        $verifier->check($statusPage->domain()->firstOrFail());

        return back();
    }

    public function destroy(string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        $statusPage->domain()->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Domain removed.')]);

        return back();
    }
}
