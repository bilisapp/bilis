<?php

use App\Enums\StatusPageDomainProblem as Problem;
use App\Enums\TeamRole;
use App\Models\StatusPage;
use App\Models\StatusPageDomain;
use App\Models\Team;
use App\Models\User;
use App\Notifications\StatusPageDomainSwitchedOff;
use App\Services\StatusPages\Domains\DomainDns;
use App\Services\StatusPages\Domains\DomainProbe;
use App\Services\StatusPages\Domains\DomainVerifier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'app.url' => 'https://bilis.example',
        'clickhouse.host' => '127.0.0.1',
        'clickhouse.port' => 8123,
        'status_pages.domains.target' => 'pages.bilis.example',
        'status_pages.domains.traefik.token' => 'traefik-secret',
        'status_pages.domains.traefik.service' => 'https-0-app@docker',
    ]);
    Http::preventStrayRequests();
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);
    Notification::fake();
    $this->travelTo('2026-12-22 12:00:00');

    $this->user = User::factory()->create();
    $this->team = Team::factory()->create(['slug' => 'acme']);
    $this->team->members()->attach($this->user, ['role' => TeamRole::Owner->value]);
    $this->page = StatusPage::factory()->create(['team_id' => $this->team->id, 'name' => 'Acme', 'slug' => 'acme']);

    // What the world looks like from here; null is "DNS did not answer".
    $this->dns = new class extends DomainDns
    {
        /** @var array<string, array<string, list<string>>> */
        public array $records = ['pages.bilis.example' => ['a' => ['198.51.100.7']]];

        public bool $down = false;

        public function cname(string $host): ?array
        {
            return $this->down ? null : $this->records[$host]['cname'] ?? [];
        }

        public function txt(string $host): ?array
        {
            return $this->down ? null : $this->records[$host]['txt'] ?? [];
        }

        public function addresses(string $host): ?array
        {
            return $this->down ? null : $this->records[$host]['a'] ?? [];
        }

        public function prove(StatusPageDomain $domain): void
        {
            $this->records[$domain->host]['cname'] = ['pages.bilis.example'];
            $this->records[$domain->recordName()]['txt'] = [$domain->recordValue()];
        }
    };
    $this->probe = new class extends DomainProbe
    {
        public bool $answers = false;

        public function serves(StatusPageDomain $domain): bool
        {
            return $this->answers;
        }
    };
    $this->app->instance(DomainDns::class, $this->dns);
    $this->app->instance(DomainProbe::class, $this->probe);
});

function checkDomain(StatusPageDomain $domain): StatusPageDomain
{
    app(DomainVerifier::class)->check($domain->refresh());

    return $domain->refresh();
}

function domainFor(StatusPage $page, string $host = 'status.acme.test', string $state = ''): StatusPageDomain
{
    $factory = StatusPageDomain::factory();

    return ($state === '' ? $factory : $factory->{$state}())->create(['status_page_id' => $page->id, 'host' => $host]);
}

/* Setting one up */

it('takes a pasted address, and replaces the token when the domain changes', function () {
    $this->actingAs($this->user);
    $url = route('status-pages.domain.store', ['acme', $this->page]);

    $this->put($url, ['host' => ' https://Status.Acme.test/ '])->assertSessionHasNoErrors();
    $first = $this->page->domain()->sole();
    expect($first->host)->toBe('status.acme.test')->and($first->created_by)->toBe($this->user->id);

    $this->put($url, ['host' => 'status.acme.test'])->assertSessionHasNoErrors();
    expect($this->page->domain()->sole()->token)->toBe($first->token);

    $this->put($url, ['host' => 'status.münchen.test'])->assertSessionHasNoErrors();
    expect($this->page->domain()->sole())->host->toBe('status.xn--mnchen-3ya.test')->token->not->toBe($first->token);
});

it('refuses a host that is not a customer subdomain', function (string $host) {
    $this->actingAs($this->user)
        ->put(route('status-pages.domain.store', ['acme', $this->page]), ['host' => $host])
        ->assertSessionHasErrors('host');
})->with([
    '', 'acme.test', 'localhost', '10.0.0.1', 'bilis.example', 'pages.bilis.example', 'a.b.bilis.example',
    'a.b.test`) || Host(`bilis.example', 'status_x.acme.test', '*.acme.test', 'status.acme.test:8080', 'status.acme.test/path',
]);

it('is only for members of the team', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('status-pages.domain.store', ['acme', $this->page]), ['host' => 'status.acme.test']);
    expect(StatusPageDomain::count())->toBe(0);
});

it('goes from waiting to verified to live', function () {
    $domain = domainFor($this->page);

    expect(checkDomain($domain))->problem->toBe(Problem::NotOwned)->verified_at->toBeNull();

    $this->dns->records[$domain->recordName()]['txt'] = [$domain->recordValue()];
    expect(checkDomain($domain))->problem->toBe(Problem::NotPointing)->verified_at->toBeNull();

    $this->dns->prove($domain);
    expect(checkDomain($domain))->problem->toBe(Problem::NoCertificate)
        ->verified_host->toBe('status.acme.test')->live_at->toBeNull()
        ->and($domain->next_check_at->equalTo(now()->addMinute()))->toBeTrue();
    $this->get('/status/acme')->assertOk();

    $this->probe->answers = true;
    expect(checkDomain($domain))->problem->toBeNull()->live_at->not->toBeNull()
        ->and($domain->next_check_at->equalTo(now()->addHour()))->toBeTrue();
    $this->get('/status/acme')->assertRedirect('https://status.acme.test/')->assertStatus(302);
    $this->get('/status/acme/feed.xml')->assertRedirect('https://status.acme.test/feed.xml');
});

it('accepts a flattened CNAME only when every address is ours', function () {
    $domain = domainFor($this->page);
    $this->dns->records[$domain->recordName()]['txt'] = [$domain->recordValue()];

    $this->dns->records[$domain->host]['a'] = ['198.51.100.7', '192.0.2.1'];
    expect(checkDomain($domain)->verified_at)->toBeNull();

    $this->dns->records[$domain->host]['a'] = ['198.51.100.7'];
    expect(checkDomain($domain)->verified_at)->not->toBeNull();
});

it('stops looking after a week, until asked again', function () {
    $domain = domainFor($this->page);
    $this->travel(8)->days();
    expect(checkDomain($domain)->next_check_at)->toBeNull();

    $this->dns->prove($domain);
    $this->actingAs($this->user)->post(route('status-pages.domain.check', ['acme', $this->page]))->assertRedirect();
    expect($domain->refresh()->verified_at)->not->toBeNull();
});

/* Who owns a name */

it('does not let an unproven claim block the real owner', function () {
    domainFor(StatusPage::factory()->create());
    $domain = domainFor($this->page);
    $this->dns->prove($domain);

    expect(checkDomain($domain)->verified_host)->toBe('status.acme.test');
});

it('keeps a proven name from a second page, and moves it once the first loses its record', function () {
    $holder = domainFor(StatusPage::factory()->create(), state: 'live');
    $domain = domainFor($this->page);
    $this->dns->prove($domain);
    $this->dns->records[$domain->recordName()]['txt'][] = $holder->recordValue();

    expect(checkDomain($domain))->problem->toBe(Problem::Taken)->verified_host->toBeNull()
        ->and($holder->refresh()->verified_host)->toBe('status.acme.test');

    $this->dns->prove($domain);
    expect(checkDomain($domain)->verified_host)->toBe('status.acme.test')
        ->and($holder->refresh())->verified_host->toBeNull()->problem->toBe(Problem::SwitchedOff);
});

it('does not take a name away because DNS did not answer', function () {
    $holder = domainFor(StatusPage::factory()->create(), state: 'live');
    $this->dns->down = true;

    expect(checkDomain(domainFor($this->page))->verified_at)->toBeNull();

    $this->travel(30)->days();
    expect(checkDomain($holder))->live_at->not->toBeNull()->failing_since->toBeNull();
});

it('frees the name of a deleted team', function () {
    $other = StatusPage::factory()->create();
    $holder = domainFor($other, state: 'live');
    $other->team->delete();
    $domain = domainFor($this->page);
    $this->dns->prove($domain);
    $this->dns->records[$domain->recordName()]['txt'][] = $holder->recordValue();

    expect(checkDomain($domain)->verified_host)->toBe('status.acme.test');
});

it('sends visitors back to Bilis when records vanish, then switches off and says so', function () {
    $domain = domainFor($this->page, state: 'live');

    expect(checkDomain($domain))->failing_since->not->toBeNull()->verified_host->not->toBeNull();
    $this->get('/status/acme')->assertOk();
    Notification::assertNothingSent();

    $this->travel(73)->hours();
    expect(checkDomain($domain))->problem->toBe(Problem::SwitchedOff)->verified_host->toBeNull()->next_check_at->toBeNull();
    Notification::assertSentToTimes($this->user, StatusPageDomainSwitchedOff::class, 1);
    expect((new StatusPageDomainSwitchedOff($domain->host, $this->page->id, 'Acme', 'acme'))->toMail($this->user)->render()->toHtml())
        ->toContain('status.acme.test');

    $this->dns->prove($domain);
    $this->probe->answers = true;
    expect(checkDomain($domain))->problem->toBeNull()->live_at->not->toBeNull();
});

/* The customer's host */

it('serves the page and its feed on the domain, and nothing else', function () {
    $domain = domainFor($this->page, state: 'live');

    $response = $this->get('https://status.acme.test/')->assertOk()
        ->assertSee('Acme status')
        ->assertSee('<link rel="canonical" href="https://status.acme.test/">', false)
        ->assertDontSee('bilis.example/status', false)
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Strict-Transport-Security');
    expect($response->headers->getCookies())->toBe([]);

    $this->get('https://status.acme.test/feed.xml')->assertOk()->assertSee('https://status.acme.test/', false);
    $this->get('https://status.acme.test'.StatusPageDomain::PROOF_PATH)->assertOk()->assertContent($domain->recordValue());

    foreach (['/login', '/register', '/up', '/acme/dashboard', '/status/acme', '/docs', '/horizon', '/mcp', '/api/v1/logs', '/api/internal/traefik/status-domains', '/styleguide', '/install.sh'] as $path) {
        $this->actingAs($this->user)->get('https://status.acme.test'.$path)->assertNotFound()->assertContent('Not found.');
    }

    foreach (['/', '/login', '/api/v1/logs', '/mcp'] as $path) {
        $this->post('https://status.acme.test'.$path)->assertStatus(405);
    }
});

it('hides an unpublished page on its domain too', function () {
    domainFor($this->page, state: 'live');
    $this->page->update(['published' => false]);
    $this->get('https://status.acme.test/')->assertNotFound();
});

it('leaves our own hosts, and unproven ones, to the app', function () {
    domainFor($this->page);

    $this->get('https://bilis.example/login')->assertOk()->assertHeader('Strict-Transport-Security');
    $this->get('https://status.acme.test/login')->assertOk();
    $this->get('http://127.0.0.1/up')->assertOk();
});

/* Traefik */

it('gives Traefik a router pair per proven domain', function () {
    $domain = domainFor($this->page, state: 'verified');
    domainFor(StatusPage::factory()->create(), 'status.unproven.test');
    $gone = StatusPage::factory()->create();
    domainFor($gone, 'status.gone.test', 'live');
    $gone->team->delete();

    $this->withToken('traefik-secret')->getJson('/api/internal/traefik/status-domains')->assertOk()->assertExactJson(['http' => [
        'middlewares' => ['bilis-status-https' => ['redirectScheme' => ['scheme' => 'https']]],
        'routers' => [
            "bilis-status-{$domain->id}" => [
                'rule' => 'Host(`status.acme.test`)', 'entryPoints' => ['https'], 'service' => 'https-0-app@docker',
                'tls' => ['certResolver' => 'letsencrypt'],
            ],
            "bilis-status-{$domain->id}-http" => [
                'rule' => 'Host(`status.acme.test`)', 'entryPoints' => ['http'], 'middlewares' => ['bilis-status-https'],
                'service' => 'https-0-app@docker',
            ],
        ],
    ]]);
});

it('never sends an empty routers element, which Traefik rejects', function () {
    config(['status_pages.domains.traefik.service' => 'http://bilis:8080']);

    $this->withToken('traefik-secret')->getJson('/api/internal/traefik/status-domains')
        ->assertJsonMissingPath('http.routers')
        ->assertJsonPath('http.services.bilis-status.loadBalancer.servers.0.url', 'http://bilis:8080')
        ->assertSee('"http://bilis:8080"', false);
});

it('needs the token', function () {
    $this->getJson('/api/internal/traefik/status-domains')->assertUnauthorized();
    $this->withToken('wrong')->getJson('/api/internal/traefik/status-domains')->assertUnauthorized();
});

/* Off, and the scheduler */

it('is off until it is configured, even for domains that were live', function () {
    domainFor($this->page, state: 'live');
    config(['status_pages.domains.traefik.token' => '']);

    $this->getJson('/api/internal/traefik/status-domains')->assertNotFound();
    $this->get('/status/acme')->assertOk();
    $this->actingAs($this->user)->get(route('status-pages.edit', ['acme', $this->page]))
        ->assertInertia(fn (Assert $page) => $page->where('domain', null));
    $this->put(route('status-pages.domain.store', ['acme', $this->page]), ['host' => 'a.acme.test'])->assertForbidden();
});

it('checks only what is due, every minute', function () {
    $due = domainFor($this->page);
    $later = domainFor(StatusPage::factory()->create(), 'status.later.test');
    $later->update(['next_check_at' => now()->addMinute()]);

    $this->artisan('status-pages:check-domains')->assertSuccessful();

    expect($due->refresh()->checked_at)->not->toBeNull()->and($later->refresh()->checked_at)->toBeNull();

    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'status-pages:check-domains'));
    expect($event?->expression)->toBe('* * * * *');
});

it('shows the records in the editor and removes the domain', function () {
    $domain = domainFor($this->page);

    $this->actingAs($this->user)->get(route('status-pages.edit', ['acme', $this->page]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('domain.target', 'pages.bilis.example')
            ->where('domain.current.recordName', '_bilis-status.status.acme.test')
            ->where('domain.current.recordValue', 'bilis-verify='.$domain->token));

    $this->delete(route('status-pages.domain.destroy', ['acme', $this->page]))->assertRedirect();
    expect(StatusPageDomain::count())->toBe(0);
});
