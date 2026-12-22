<?php

declare(strict_types=1);

use Tests\Support\JsonLd;
use Tests\Support\VisibleFaq;

use function Pest\Laravel\get;

it('renders the features page to a logged-out visitor', function () {
    get(route('features'))
        ->assertOk()
        ->assertSee('<title>Features — '.config('app.name').'</title>', false)
        ->assertSee('Everything Bilis does, and nothing it does not.');
});

it('carries the social card for the features page', function () {
    $title = 'Features — '.config('app.name');

    $response = get(route('features'))->assertOk();

    expect(html($response))
        ->toContain('<meta property="og:url" content="'.route('features').'">')
        ->toContain('<meta property="og:title" content="'.$title.'">')
        ->toContain('<meta name="twitter:title" content="'.$title.'">')
        ->toContain('<meta property="og:image" content="'.asset('og.png').'">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');
});

it('marks the features item as the current one in the public header', function () {
    $page = get(route('features'))->assertOk()->getContent();

    // Features opens a menu, so the page itself is that menu's "All features".
    expect(substr_count($page, 'aria-current="page"'))->toBe(1);

    // Search from the menu: the <head> carries the same URL as its canonical link.
    $link = strstr(strstr($page, 'id="menu-features"'), 'href="'.route('features').'"');

    expect(substr($link, 0, 200))->toContain('aria-current="page"');
});

it('states the four ingest endpoints and their success codes', function () {
    // The page's whole job is being specific; a rewrite that drops the
    // contract has removed the reason to read it.
    get(route('features'))
        ->assertOk()
        ->assertSee('/api/v1/logs', false)
        ->assertSee('/api/v1/traces', false)
        ->assertSee('/api/v1/ingest', false)
        ->assertSee('/api/{id}/envelope', false)
        ->assertSee('OTLP ExportLogsServiceRequest, JSON or protobuf')
        ->assertSee('OTLP ExportTraceServiceRequest, JSON or protobuf')
        ->assertSee('Ingest never returns 400 for a bad payload');
});

it('keeps the storage and limits claims that make the page honest', function () {
    get(route('features'))
        ->assertOk()
        ->assertSee('ORDER BY (ProjectId, Timestamp, ServiceName)')
        ->assertSee('Written is not backed up')
        // The hosted Free tier exists now; what stays pinned is that nothing
        // is purchasable and that self-hosting is not the consolation prize.
        ->assertSee('Free plan whose limits are')
        ->assertSee('no checkout, no self-serve billing')
        ->assertSee('Running it')
        ->assertDontSee('there is no hosted tier, nothing to buy')
        ->assertSee('Out on purpose')
        ->assertSee('On-call and escalation');
});

it('describes shipped features as shipped and promises nothing', function () {
    $page = html(get(route('features'))->assertOk());

    expect($page)
        ->toContain('Threshold rules over logs, traces and metrics')
        ->toContain('marked as regressed')
        ->toContain('Eleven read-only tools')
        ->not->toContain('no issue list')
        ->not->toContain('On the way')
        ->not->toContain('Until it does, keep whatever already pages you');
});

it('reads retention and the request ceiling from configuration', function () {
    config([
        'legal.log_retention_days' => 45,
        'legal.trace_summary_retention_days' => 120,
        'security.ingest_rate_limit' => 900,
        'security.ingest_rate_limit_unauthenticated' => 30,
    ]);

    get(route('features'))
        ->assertOk()
        ->assertSee('Throttled per key: 900 requests a minute, 30 without a key')
        ->assertSee('A 45-day TTL by default — 120 for trace summaries')
        ->assertSee('45 days by default, dropped a whole partition at a time');
});

it('serves the screenshots as webp with reserved space', function () {
    $page = get(route('features'))->assertOk()->getContent();

    expect($page)->not->toMatch('/screenshot-[a-z-]+\.png/')
        ->and(substr_count($page, 'decoding="async"'))->toBe(2);

    preg_match_all('/\/(screenshot-[a-z-]+\.webp)/', $page, $files);

    expect($files[1])->toHaveCount(4);

    foreach ($files[1] as $file) {
        expect(public_path($file))->toBeFile();
    }
});

it('stays Blade only and never boots inertia', function () {
    $response = get(route('features'))->assertOk();

    // The marketing bundle is loaded for the copy buttons; the Inertia root
    // must never follow it onto a public page.
    $response->assertSee('marketing', false)
        ->assertDontSee('data-page=', false)
        ->assertDontSee('data-fold-gradient', false);
});

it('publishes one visible FAQ that matches its structured data', function () {
    VisibleFaq::assertMatches(get(route('features'))->assertOk()->getContent(), 6);
});

it('describes the software in structured data', function () {
    expect(JsonLd::nodes(get(route('features'))->assertOk()->getContent()))->toHaveKeys(['SoftwareApplication']);
});
