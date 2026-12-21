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
                    ->where('agentChecks.checks.0.failing', false)
                    ->where('agentChecks.truncated', false)));
    });

    it('says when there are more agent checks than it lists, and fails an answer outside 2xx/3xx', function () {
        $at = (string) now()->getTimestamp();
        Http::fake(['127.0.0.1:8123/*' => Http::response(implode('', array_map(fn (int $index): string => json_encode([
            'ProjectId' => (string) $this->project->id, 'Host' => 'web-1', 'Url' => "http://localhost/{$index}",
            'LastSeen' => $at, 'Ms' => 1.5, 'StatusAt' => $at, 'Status' => $index === 0 ? '101' : '200', 'ErrorAt' => '0', 'Error' => '',
        ])."\n", range(0, 200))))]);

        $this->get(route('uptime.index', ['current_team' => 'acme']))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('agentChecks.checks', 200)
                    ->where('agentChecks.truncated', true)
                    ->where('agentChecks.checks.0.failing', true)
                    ->where('agentChecks.checks.1.failing', false)));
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
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id, 'url' => 'https://api.shop.example/health', 'headers' => ['Authorization' => 'Bearer s3cret']]);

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

    it('asks for a stored header value again when the URL moves to another server', function (string $url, bool $refused) {
        $check = UptimeCheck::factory()->create([
            'project_id' => $this->project->id,
            'url' => 'https://api.shop.example/health',
            'headers' => ['Authorization' => 'Bearer s3cret'],
        ]);

        $response = $this->put(route('uptime.update', ['current_team' => 'acme', 'uptimeCheck' => $check->id]), checkPayload($this->project, [
            'url' => $url,
            'headers' => [['name' => 'authorization', 'value' => '']],
        ]));

        $refused
            ? $response->assertSessionHasErrors('headers.0.value')
            : $response->assertSessionHasNoErrors();

        expect($check->fresh()->url)->toBe($refused ? 'https://api.shop.example/health' : $url);
    })->with([
        'another host' => ['https://evil.example/health', true],
        'another port' => ['https://api.shop.example:8443/health', true],
        'plain http' => ['http://api.shop.example/health', true],
        'another path' => ['https://api.shop.example/up', false],
        'the default port spelled out' => ['https://API.shop.example:443/health', false],
    ]);

    it('refuses two headers whose names differ only in case', function () {
        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project, [
            'headers' => [['name' => 'X-Token', 'value' => 'a'], ['name' => 'x-token', 'value' => 'b']],
        ]))->assertSessionHasErrors('headers.0.name');

        expect(UptimeCheck::query()->count())->toBe(0);
    });

    it('refuses a regular expression the probes cannot compile, and takes one with slashes', function () {
        $save = fn (string $pattern) => $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project, [
            'validations' => [['type' => 'regex', 'value' => $pattern]],
        ]));

        $save('foo(?=bar)')->assertSessionHasErrors(['validations.0.value' => 'The probes use RE2 regular expressions, which do not support lookaround ((?=…).']);
        $save('foo(bar')->assertSessionHasErrors(['validations.0.value' => 'This is not a valid regular expression.']);
        $save('https:\/\/shop/up')->assertSessionHasNoErrors();
    });

    it('keeps a body of "0" and sends header names as strings', function () {
        $this->post(route('uptime.store', ['current_team' => 'acme']), checkPayload($this->project, [
            'method' => 'POST',
            'body' => '0',
            'headers' => [['name' => '42', 'value' => 'x']],
        ]))->assertSessionHasNoErrors();

        $check = UptimeCheck::query()->sole();

        expect($check->body)->toBe('0');

        $this->get(route('uptime.edit', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertInertia(fn (Assert $page) => $page->where('check.headerNames', ['42'])->where('check.body', '0'));
        $this->get(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertInertia(fn (Assert $page) => $page->where('check.headerNames', ['42'])->where('check.hasBody', true));
    });
});

describe('a check', function () {
    it('counts every incident though it lists the latest fifty', function () {
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id]);
        UptimeIncident::factory()->count(53)->create(['uptime_check_id' => $check->id]);

        $this->get(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $check->id]))
            ->assertInertia(fn (Assert $page) => $page->has('incidents', 50)->where('incidentCount', 53));
    });

    it('looks for the latest runs over seven days, whatever the chart range', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response(json_encode([
            'Region' => 'eu-west', 'At' => (string) now()->subHours(5)->getTimestamp(), 'Result' => 'up', 'Cause' => '',
            'Status' => '200', 'Error' => '', 'Ms' => 120.4,
        ])."\n")]);
        $check = UptimeCheck::factory()->create(['project_id' => $this->project->id]);

        $this->get(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $check->id, 'range' => '1h']))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('latestRuns.days', 7)
                    ->where('latestRuns.regions.0.region', 'eu-west')
                    ->where('latestRuns.regions.0.at', now()->subHours(5)->toIso8601ZuluString())
                    ->missing('responseTimes.latest')));

        $from = Http::recorded()
            ->filter(fn (array $pair): bool => str_contains($pair[0]->body(), 'AS Result'))
            ->map(function (array $pair): string {
                parse_str((string) parse_url($pair[0]->url(), PHP_URL_QUERY), $query);

                return $query['param_from'];
            })->values()->all();

        expect($from)->toBe([now()->subDays(7)->format('Y-m-d H:i:s')]);
    });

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
