<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use App\Models\UptimeIncident;
use App\Services\StatusPages\StatusPageReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * What people write about an outage on their status page.
 */
class StatusPageUpdatesController extends Controller
{
    public function __construct(private readonly StatusPageReport $report) {}

    /**
     * Post an update on an incident of a check the page shows.
     */
    public function store(Request $request, string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        $validated = $request->validate([
            'uptime_incident_id' => [
                'required',
                'integer',
                Rule::exists(UptimeIncident::class, 'id')->whereIn('uptime_check_id', $statusPage->checks()->pluck('uptime_checks.id')->all()),
            ],
            'author' => ['nullable', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $statusPage->updates()->create([...$validated, 'created_by' => $request->user()?->id]);
        $this->report->forget($statusPage);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Update posted.')]);

        return back();
    }

    public function destroy(string $currentTeam, StatusPage $statusPage, int $update): RedirectResponse
    {
        $statusPage->updates()->findOrFail($update)->delete();
        $this->report->forget($statusPage);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Update deleted.')]);

        return back();
    }
}
