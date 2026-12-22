<?php

declare(strict_types=1);

use App\Services\Localization\PublicMenu;
use Tests\Support\JsonLd;
use Tests\Support\VisibleFaq;

use function Pest\Laravel\get;

$features = ['logs', 'traces', 'metrics', 'issues', 'alerts', 'uptime', 'status-pages', 'autofix'];

it('renders the features page to a logged-out visitor', function () {
    get(route('features'))
        ->assertOk()
        ->assertSee('<title>Features — '.config('app.name').'</title>', false)
        ->assertSee('From the first sign of trouble to the fix.');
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

it('is an index: one card per feature, each leading to its own page', function () {
    $page = html(get(route('features'))->assertOk());
    $index = substr($page, strpos($page, '<main>'), strpos($page, '</main>') - strpos($page, '<main>'));

    foreach (array_merge(...array_values(PublicMenu::features())) as $feature) {
        expect($feature['page'])->toStartWith('features.')
            ->and($index)->toContain('href="'.route($feature['page']).'"')
            ->toContain($feature['plate']['image']);
    }
});

it('still answers the links into the old single page', function (string $anchor) {
    get(route('features'))->assertOk()->assertSee('id="'.$anchor.'"', false);
})->with(['viewer', 'traces', 'dashboard', 'issues', 'alerts', 'uptime', 'autofix', 'mcp', 'ingest', 'projects', 'running']);

it('gives every feature a page of its own', function (string $feature) {
    $route = 'features.'.$feature;
    $page = (string) get(route($route))->assertOk()->getContent();
    $item = collect(PublicMenu::features())->flatten(1)->firstWhere('page', $route);

    expect($page)->toMatch('~<link rel="canonical"\s+href="'.preg_quote(route($route), '~').'">~')
        ->toContain('>'.e($item['plate']['line']).'</h1>')
        ->toContain($item['plate']['image'])
        ->not->toContain('data-page=')
        ->and(substr_count($page, '<h1'))->toBe(1)
        ->and(JsonLd::nodes($page))->toHaveKeys(['BreadcrumbList', 'FAQPage']);

    VisibleFaq::assertMatches($page, 3);

    // Every address on the page that is ours leads somewhere.
    preg_match_all('/href="'.preg_quote(url('/docs'), '/').'(\/[^"#]+)/', $page, $docs);

    foreach (array_unique($docs[1]) as $path) {
        get('/docs'.$path)->assertSuccessful();
    }
})->with($features);

it('has a title and description of its own for every feature', function () use ($features) {
    $seen = [];

    foreach ($features as $feature) {
        $page = (string) get(route('features.'.$feature))->assertOk()->getContent();
        preg_match('/<title>(.*?)<\/title>/s', $page, $title);
        preg_match('/<meta name="description"\s+content="([^"]*)"/', $page, $description);

        expect(mb_strlen(html_entity_decode($description[1])))->toBeGreaterThan(70)->toBeLessThanOrEqual(165);
        array_push($seen, $title[1], $description[1]);
    }

    expect(array_unique($seen))->toHaveCount(count($features) * 2);
});

it('keeps the marketing words the brand rules ban off the feature pages', function (string $feature) {
    $page = (string) get(route('features.'.$feature))->assertOk()->getContent();
    $main = strip_tags(substr($page, strpos($page, '<main>'), strpos($page, '</main>') - strpos($page, '<main>')));
    $rules = json_decode((string) file_get_contents(base_path('marketing/brand/rules.json')), true);

    foreach (array_keys($rules['never']) as $pattern) {
        expect(preg_match('~'.$pattern.'~i', html_entity_decode($main)))->toBe(0, "{$feature} matches {$pattern}");
    }

    expect($main)->not->toContain('Honest limits')->not->toContain('Out on purpose');
})->with($features);

it('reads retention from configuration', function () {
    config(['legal.log_retention_days' => 45, 'legal.trace_summary_retention_days' => 120]);

    get(route('features.logs'))->assertOk()->assertSee('keeps log lines for 45 days');
    get(route('features.traces'))->assertOk()->assertSee('for 45 days by default')->assertSee('stays for 120 days');
});

it('shows the product on every feature page and says the data is an example', function (string $feature) {
    get(route('features.'.$feature))->assertOk()->assertSee('id="product"', false)->assertSee('Example data.');
})->with($features);

it('stays Blade only and never boots inertia', function () {
    $response = get(route('features'))->assertOk();

    $response->assertDontSee('data-page=', false)
        ->assertDontSee('data-fold-gradient', false);
});

it('describes the software in structured data', function () {
    expect(JsonLd::nodes(get(route('features'))->assertOk()->getContent()))->toHaveKeys(['SoftwareApplication']);
});
