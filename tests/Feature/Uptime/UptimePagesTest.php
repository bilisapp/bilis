<?php

use App\Enums\TeamRole;
use App\Enums\UptimeState;
use App\Models\Project;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Models\User;
use App\Services\Uptime\UptimeBadge;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['clickhouse.host' => '127.0.0.1', 'clickhouse.port' => 8123, 'uptime.probes' => []]);
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00:00', 'UTC'));

    $this->user = User::factory()->create();
    $this->team = Team::factory()->create(['slug' => 'acme']);
    $this->team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
    $this->project = Project::factory()->forTeam($this->team)->create(['name' => 'Shop', 'slug' => 'shop']);
    $this->actingAs($this->user);
});

/**
 * A valid editor submission.
 *
 * @return array<string, mixed>
 */
function checkPayload(Project $project, array $overrides = []): array
{
    return [
        'project_id' => $project->id,
        'name' => 'Checkout API',
        'url' => 'https://api.shop.example/health',
        'method' => 'GET',
        'headers' => [['name' => 'Authorization', 'value' => 'Bearer s3cret']],
        'body' => '',
        'validations' => [
            ['type' => 'contains', 'value' => 'ok'],
            ['type' => 'json_path', 'path' => '$.status', 'value' => 'ok'],
        ],
        'interval' => 60,
        'follow_redirects' => true,
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists the team\'s checks, down first, with 30 daily bars and uptime from incidents', function () {
        $up = UptimeCheck::factory()->create(['project_id' => $this->project->id, 'name' => 'Alpha', 'created_at' => now()->subDays(40)]);
        $down = UptimeCheck::factory()->down()->create(['project_id' => $this->project->id, 'name' => 'Zulu', 'created_at' => now()->subDays(40)]);
        UptimeCheck::factory()->create(); // another team's

        // 72 minutes down a day ago: 5% of that day, 0.1667% of 30 days.
        UptimeIncident::factory()->create([
            'uptime_check_id' => $down->id,
            'started_at' => now()->subDay()->startOfDay()->addHours(6),
            'ended_at' => now()->subDay()->startOfDay()->addHours(6)->addMinutes(72),
        ]);

        $this->get(route('uptime.index', ['current_team' => 'acme']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('uptime/Index')
                ->has('checks', 2)
                ->where('checks.0.name', 'Zulu')
                ->where('checks.0.state', 'down')
                ->where('checks.1.name', 'Alpha')
                ->has('checks.0.daily', 30)
                ->where('checks.0.daily.28.uptime', 95)
                ->where('checks.0.daily.28.downSeconds', 4320)
                ->where('checks.0.uptime30d', 99.833)
                ->where('checks.1.uptime30d', 100)
                ->where('counts.down', 1)
                ->where('counts.up', 0)
                ->where('probes.regions', [])
                ->missing('agentChecks'));
    });

    it('reads the agents\' own checks as a deferred prop over the team\'s projects', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response(json_encode([
            'ProjectId' => (string) $this->project->id, 'Host' => 'web-1', 'Url' => 'http://localhost:8080/up',
            'LastSeen' => (string) now()->getTimestamp(), 'Ms' => 12.3, 'StatusAt' => (string) now()->getTimestamp(),
            'Status' => '200', 'ErrorAt' => '0', 'Error' => '',
        ])."\n")]);

        $this->get(route('uptime.index', ['current_team' => 'acme']))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('agentChecks.unavailable', false)
                    ->where('agentChecks.checks.0.host', 'web-1')
                    ->where('agentChecks.checks.0.projectName', 'Shop')
                    ->where('agentChecks.checks.0.status', 200)
                    ->where('agentChecks.checks.0.failing', false)));
    });
});

describe('create and update', function () {
    it('creates a check with encrypted headers and the probe vocabulary', function () {
        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $check = UptimeCheck::query()->sole();

        expect($check->headers)->toBe(['Authorization' => 'Bearer s3cret'])
            ->and($check->validations)->toBe([
                ['type' => 'contains', 'value' => 'ok'],
                ['type' => 'json_path', 'path' => '$.status', 'value' => 'ok'],
            ])
            ->and($check->target_key)->toBe(UptimeCheck::targetKeyFor($check))
            ->and($check->created_by)->toBe($this->user->id)
            ->and($check->state)->toBe(UptimeState::Unknown)
            ->and(DB::table('uptime_checks')->value('headers'))->not->toContain('s3cret');
    });

    it('refuses another team\'s project, a non-http URL, credentials in the URL and a bad path', function () {
        $foreign = Project::factory()->create();

        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($foreign, [
            'url' => 'ftp://files.example/',
            'validations' => [['type' => 'json_path', 'path' => 'status', 'value' => 'ok'], ['type' => 'min_size', 'value' => 'big']],
        ]))->assertSessionHasErrors(['project_id', 'url', 'validations.0.path', 'validations.1.value']);

        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project, [
            'url' => 'https://user:pass@api.shop.example/',
        ]))->assertSessionHasErrors(['url' => 'Put credentials in a header, not in the URL.']);

        expect(UptimeCheck::query()->count())->toBe(0);
    });

    it('refuses the same exact request twice in one project', function () {
        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project))->assertSessionHasNoErrors();
        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project, ['name' => 'Again']))
            ->assertSessionHasErrors(['url' => 'This project already has a check for this exact request.']);
    });

    it('keeps a stored header value when the edit leaves it blank', function () {
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id, 'headers' => ['Authorization' => 'Bearer s3cret']]);

        $this->get(route('uptime.edit', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('uptime/Edit')
                ->where('check.headerNames', ['Authorization'])
                ->missing('check.headers'));

        $this->put(route('uptime.update', ['current_team' => 'acme', 'uptimeCheck' => $check->id]), checkPayload($this->project, [
            'headers' => [['name' => 'Authorization', 'value' => ''], ['name' => 'X-Extra', 'value' => '1']],
            'interval' => 300,
        ]))->assertSessionHasNoErrors();

        $check->refresh();

        expect($check->headers)->toBe(['Authorization' => 'Bearer s3cret', 'X-Extra' => '1'])
            ->and($check->interval)->toBe(300);
    });
});

describe('a check', function () {
    it('is a 404 from another team', function () {
        $foreign = UptimeCheck::factory()->create();

        $this->get(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $foreign->id]))->assertNotFound();
        $this->delete(route('uptime.destroy', ['current_team' => 'acme', 'uptimeCheck' => $foreign->id]))->assertNotFound();

        expect($foreign->fresh())->not->toBeNull();
    });

    it('shows uptime windows, incidents with a logs link, and never header values', function () {
        $check = UptimeCheck::factory()->create([
            'project_id' => $this->project->id,
            'headers' => ['Authorization' => 'Bearer s3cret'],
            'created_at' => now()->subDays(100),
        ]);
        UptimeIncident::factory()->create([
            'uptime_check_id' => $check->id,
            'started_at' => now()->subHours(2),
            'ended_at' => now()->subHours(2)->addMinutes(36),
        ]);

        $response = $this->get(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('uptime/Show')
                ->where('uptime.24h', 97.5)
                ->has('daily', 90)
                ->has('incidents', 1)
                ->where('incidents.0.durationSeconds', 2160)
                ->where('incidents.0.logsHref', fn (string $href): bool => str_contains($href, '/acme/logs?project=shop'))
                ->where('check.headerNames', ['Authorization'])
                ->where('range', '24h'));

        expect($response->getContent())->not->toContain('s3cret');
    });

    it('pauses, closing an open incident, and resumes', function () {
        $check = UptimeCheck::factory()->down()->create(['project_id' => $this->project->id]);
        $incident = UptimeIncident::factory()->open()->create(['uptime_check_id' => $check->id]);

        $this->post(route('uptime.toggle', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))->assertRedirect();

        $check->refresh();
        expect($check->enabled)->toBeFalse()
            ->and($check->paused_at)->not->toBeNull()
            ->and($check->state)->toBe(UptimeState::Unknown)
            ->and($incident->fresh()->ended_at)->not->toBeNull();

        $this->post(route('uptime.toggle', ['current_team' => 'acme', 'uptimeCheck' => $check->id]));
        expect($check->fresh()->enabled)->toBeTrue()->and($check->fresh()->paused_at)->toBeNull();
    });

    it('mutes for a while and unmutes', function () {
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id]);

        $this->post(route('uptime.mute', ['current_team' => 'acme', 'uptimeCheck' => $check->id]), ['until' => '1d']);
        expect($check->fresh()->muted_until?->equalTo(now()->addDay()))->toBeTrue();

        $this->post(route('uptime.mute', ['current_team' => 'acme', 'uptimeCheck' => $check->id]), ['until' => 'off']);
        expect($check->fresh()->muted_until)->toBeNull();

        $this->post(route('uptime.mute', ['current_team' => 'acme', 'uptimeCheck' => $check->id]), ['until' => 'forever'])
            ->assertSessionHasErrors('until');
    });

    it('deletes the check and its incidents', function () {
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id]);
        UptimeIncident::factory()->create(['uptime_check_id' => $check->id]);

        $this->delete(route('uptime.destroy', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertRedirect(route('uptime.index', ['current_team' => 'acme']));

        expect(UptimeCheck::query()->count())->toBe(0)->and(UptimeIncident::query()->count())->toBe(0);
    });
});

it('counts the team\'s down checks for the sidebar, paused ones excluded', function () {
    UptimeCheck::factory()->down()->create(['project_id' => $this->project->id]);
    UptimeCheck::factory()->down()->paused()->create(['project_id' => $this->project->id]);
    UptimeCheck::factory()->down()->create(); // another team's

    expect(app(UptimeBadge::class)->forTeam($this->team))->toBe(['down' => 1]);
});
