<?php

use App\Services\Tools\ToolCatalog;

use function Pest\Laravel\get;

/**
 * Every node of every JSON-LD block on a page, by its `@type`.
 *
 * @return array<string, array<string, mixed>>
 */
function toolNodes(string $content): array
{
    preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $content, $blocks);

    return collect($blocks[1])
        ->flatMap(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@graph'])
        ->keyBy('@type')
        ->all();
}

dataset('tools', [
    'tools.log-cost',
    'tools.uptime',
    'tools.collector-config',
    'tools.percentile',
    'tools.log-levels',
    'tools.traceparent',
    'tools.timestamp',
    'tools.crawler-view',
]);

it('lists every tool on the index', function () {
    get(route('tools.index'))
        ->assertOk()
        ->assertSee(route('tools.log-cost'), false)
        ->assertSee(route('tools.uptime'), false)
        ->assertSee(route('tools.collector-config'), false)
        ->assertSee(route('tools.percentile'), false)
        ->assertSee(route('tools.log-levels'), false)
        ->assertSee(route('tools.traceparent'), false)
        ->assertSee(route('tools.timestamp'), false)
        ->assertSee(route('tools.crawler-view'), false);
});

it('features four tools for the homepage', function () {
    expect(array_column(ToolCatalog::featured(), 'route'))
        ->toBe(['tools.log-cost', 'tools.uptime', 'tools.collector-config', 'tools.timestamp']);
});

it('renders every tool without inertia and with structured data', function (string $route) {
    $page = html(get(route($route))->assertOk());

    expect($page)
        ->not->toContain('data-page=')
        ->toContain('application/ld+json')
        ->toContain('"@type":"WebApplication"')
        ->toContain('data-tool-form')
        ->toContain('data-tool-result')
        ->toContain('<link rel="canonical" href="'.route($route).'">');
})->with('tools');

it('leaves no untranslated key or unfilled placeholder on a tool page', function (string $route) {
    $content = (string) get(route($route))->assertOk()->getContent();

    expect($content)
        ->not->toMatch('#tools/[a-z-]+\.[a-z]#')
        ->not->toMatch('#[\s">(]:(?:home|docs|class|name|features|count|level|value|relative|duration|variable|quorum|uptime|metrics|shippers|agent|megabytes)\b#');
})->with('tools');

it('describes the page as a free application inside the site graph', function (string $route) {
    $nodes = toolNodes((string) get(route($route))->assertOk()->getContent());

    expect($nodes['WebApplication'])
        ->toMatchArray(['url' => route($route), 'inLanguage' => 'en', 'isAccessibleForFree' => true])
        ->and($nodes['WebApplication']['publisher'])->toBe(['@id' => $nodes['Organization']['@id']])
        ->and(array_column($nodes['BreadcrumbList']['itemListElement'], 'item'))
        ->toBe([route('home'), route('tools.index'), route($route)]);
})->with('tools');

it('marks up exactly the questions it shows', function (string $route) {
    $content = (string) get(route($route))->assertOk()->getContent();
    $marked = array_map(
        fn (array $question): array => [$question['name'], $question['acceptedAnswer']['text']],
        toolNodes($content)['FAQPage']['mainEntity'],
    );

    preg_match('#<section[^>]*aria-labelledby="faq".*?</section>#s', $content, $section);
    preg_match_all('#<dt[^>]*>(.*?)</dt>\s*<dd[^>]*>(.*?)</dd>#s', $section[0], $shown, PREG_SET_ORDER);

    expect(count($marked))->toBeGreaterThanOrEqual(3)
        ->and($marked)->toBe(array_map(
            fn (array $pair): array => [html_entity_decode($pair[1], ENT_QUOTES), html_entity_decode($pair[2], ENT_QUOTES)],
            $shown,
        ));
})->with('tools');

it('answers the question under the heading in 40 to 60 words', function (string $route) {
    preg_match('#data-test="tool-answer"\s*>(.*?)</p>#s', (string) get(route($route))->getContent(), $answer);

    expect(preg_match_all('/\S*[\p{L}\p{N}]\S*/u', html_entity_decode($answer[1])))->toBeBetween(40, 60);
})->with(['tools.log-cost', 'tools.uptime', 'tools.collector-config', 'tools.percentile', 'tools.log-levels', 'tools.traceparent', 'tools.crawler-view']);

it('computes the cost estimate on the server from the query string', function () {
    get(route('tools.log-cost', ['eps' => 1000, 'size' => 500, 'ingest' => 0.10, 'index' => 1.70, 'retention' => 15, 'ratio' => 10]))
        ->assertOk()
        ->assertSee('$4,536', false)
        ->assertSee('64.8 GB', false);
});

it('never answers a tool with a validation error', function () {
    get(route('tools.log-cost', ['eps' => 'NaN', 'size' => ['a' => 'b']]))->assertOk();
    get(route('tools.timestamp', ['value' => str_repeat('9', 500), 'unit' => 'fortnights', 'tz' => '../../etc']))->assertOk();
    get(route('tools.traceparent', ['value' => str_repeat('-', 2000)]))->assertOk();
    get(route('tools.log-levels', ['level' => ['x']]))->assertOk();
});

it('looks a level up on the server', function () {
    get(route('tools.log-levels', ['level' => 'critical']))
        ->assertOk()
        ->assertSee('ERROR2 · 18', false);

    get(route('tools.log-levels', ['level' => 'shouting']))
        ->assertOk()
        ->assertSee('data-test="level-none"', false);
});

it('decodes a traceparent on the server', function () {
    get(route('tools.traceparent', ['value' => '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01']))
        ->assertOk()
        ->assertSee('data-test="traceparent-valid"', false)
        ->assertSee('4bf92f3577b34da6a3ce929d0e0e4736');

    get(route('tools.traceparent', ['value' => '00-00000000000000000000000000000000-00f067aa0ba902b7-01']))
        ->assertOk()
        ->assertSee('data-test="traceparent-errors"', false);
});

it('generates a traceparent when asked or when empty', function () {
    get(route('tools.traceparent', ['generate' => 1]))
        ->assertOk()
        ->assertSee('data-test="traceparent-generated"', false);
});

it('converts a timestamp on the server', function () {
    get(route('tools.timestamp', ['value' => '1760020200123456789']))
        ->assertOk()
        ->assertSee('2025-10-09T14:30:00.123456789Z')
        ->assertSee('&quot;timeUnixNano&quot;: &quot;1760020200123456789&quot;', false);

    get(route('tools.timestamp', ['value' => 'yesterday-ish?!']))
        ->assertOk()
        ->assertSee('data-test="timestamp-error"', false);
});

it('answers a typed date with its timestamp first', function () {
    $page = html(get(route('tools.timestamp', ['value' => '2026-12-10 14:30:00', 'tz' => 'Europe/Bratislava']))->assertOk());

    expect($page)->toContain('data-test="timestamp-s">1796909400<')
        ->and(strpos($page, 'data-test="timestamp-s"'))->toBeLessThan(strpos($page, 'data-test="timestamp-iso"'));

    $page = html(get(route('tools.timestamp', ['value' => '1796913000']))->assertOk());

    expect($page)->toContain('2026-12-10T14:30:00.000000000Z')
        ->and(strpos($page, 'data-test="timestamp-iso"'))->toBeLessThan(strpos($page, 'data-test="timestamp-s"'));
});

it('leads the converter with both directions and covers milliseconds', function () {
    get(route('tools.timestamp'))
        ->assertOk()
        ->assertSee('<title>Unix timestamp converter: date to epoch and back', false)
        ->assertSee('Unix timestamp converter: date to epoch, epoch to date</h1>', false)
        ->assertSee('Milliseconds to date, and date to milliseconds');
});

it('looks up an example level until one is typed', function () {
    get(route('tools.log-levels'))
        ->assertOk()
        ->assertSee('data-test="level-example"', false)
        ->assertSee('WARN · 13', false);

    get(route('tools.log-levels', ['level' => '<b>x</b>']))
        ->assertOk()
        ->assertDontSee('data-test="level-example"', false)
        ->assertDontSee('<b>x</b>', false);
});

it('turns 99.9% over 30 days into downtime and burn rate by default', function () {
    get(route('tools.uptime'))
        ->assertOk()
        ->assertSee('data-test="uptime-allowed">43 min 12 s<', false)
        ->assertSee('data-test="uptime-burn">50×<', false)
        ->assertSee('14 h 24 min (14.4 hours)')
        ->assertSee('26 s')
        ->assertSee('99.995%');
});

it('computes a custom uptime target and survives a hostile one', function () {
    get(route('tools.uptime', ['slo' => '99.99', 'window' => 7, 'errors' => '0']))
        ->assertOk()
        ->assertSee('data-test="uptime-allowed">1 min<', false)
        ->assertSee('No errors, so the budget is not being spent.');

    get(route('tools.uptime', ['slo' => '100', 'errors' => '1e999']))
        ->assertOk()
        ->assertSee('No budget to burn');

    get(route('tools.uptime', ['slo' => ['x'], 'window' => '-4', 'errors' => '"><script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)', false);
});

it('reads the check intervals and the quorum from the configuration', function () {
    config(['uptime.intervals' => [120], 'uptime.min_regions' => 3]);

    get(route('tools.uptime'))->assertOk()->assertSee('<td>2 min</td>', false)->assertSee('at least 3 regions');
});

it('estimates percentiles from the default histogram', function () {
    get(route('tools.percentile'))
        ->assertOk()
        ->assertSee('data-test="percentile-p50">83.3<', false)
        ->assertSee('data-test="percentile-p90">375<', false)
        ->assertSee('data-test="percentile-p95">500<', false)
        ->assertSee('data-test="percentile-p99">1,000<', false);
});

it('estimates a custom histogram and explains a broken one', function () {
    get(route('tools.percentile', ['bounds' => '0.005 0.01', 'counts' => '0 100 0']))
        ->assertOk()
        ->assertSee('data-test="percentile-p50">0.0075<', false);

    foreach ([['bounds' => '<script>alert(1)</script>'], ['bounds' => '5,1'], ['counts' => '1,2'], ['counts' => '0,0,0,0,0'], ['counts' => 'INF,1,1,1,1']] as $query) {
        get(route('tools.percentile', $query))
            ->assertOk()
            ->assertSee('data-test="percentile-error"', false)
            ->assertDontSee('<script>alert(1)', false);
    }

    get(route('tools.percentile', ['bounds' => ['a'], 'counts' => ['b' => ['c']]]))->assertOk();
});

it('writes a complete collector configuration by default', function () {
    config(['app.url' => 'https://bilis.example.com']);

    get(route('tools.collector-config'))
        ->assertOk()
        ->assertSee('endpoint: "https://bilis.example.com/api"')
        ->assertSee('Authorization: "Bearer ${env:BILIS_API_KEY}"')
        ->assertDontSee('name="key"', false);
});

it('never prints a hostile endpoint into the file', function () {
    get(route('tools.collector-config', ['endpoint' => "https://a.example/\"\nservice: {}\n#<script>alert(1)</script>"]))
        ->assertOk()
        ->assertSee('data-test="collector-error"', false)
        ->assertDontSee('data-test="collector-yaml"', false)
        ->assertDontSee('<script>alert(1)', false);

    get(route('tools.collector-config', ['endpoint' => ['x'], 'signals' => 'logs', 'receivers' => [['y']], 'memory' => 'lots', 'batch' => '-1', 'flush' => '1e99']))
        ->assertOk()
        ->assertSee('data-test="collector-yaml"', false);
});

it('points canonical at the bare path, whatever the query string', function () {
    expect(html(get(route('contact.show', ['topic' => 'upgrade']))->assertOk()))
        ->toContain('<link rel="canonical" href="'.route('contact.show').'">');
});

it('lists public pages in the sitemap and nothing private', function () {
    $xml = get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
        ->getContent();

    expect($xml)
        ->toStartWith('<?xml version="1.0" encoding="UTF-8"?>')
        ->toContain('<loc>'.route('home').'</loc>')
        ->toContain('<loc>'.route('tools.timestamp').'</loc>')
        ->toContain('<loc>'.route('docs.show', ['section' => 'getting-started', 'page' => 'quickstart']).'</loc>')
        ->toContain('<loc>'.route('blog.show', ['post' => 'no-protobuf-library']).'</loc>')
        ->not->toContain(route('login'))
        ->not->toContain(route('styleguide'));

    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();
});

it('points robots.txt at the sitemap', function () {
    get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: '.route('sitemap'), false);
});

it('keeps the app and its auth screens out of the index', function () {
    get(route('login'))->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    expect(html(get(route('styleguide'))->assertOk()))->toContain('<meta name="robots" content="noindex, follow">');
    get(route('home'))->assertOk()->assertDontSee('noindex', false);
});
