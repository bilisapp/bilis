<?php

use function Pest\Laravel\get;

it('lists every tool on the index', function () {
    get(route('tools.index'))
        ->assertOk()
        ->assertSee(route('tools.log-cost'), false)
        ->assertSee(route('tools.log-levels'), false)
        ->assertSee(route('tools.traceparent'), false)
        ->assertSee(route('tools.timestamp'), false)
        ->assertSee(route('tools.crawler-view'), false);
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
})->with(['tools.log-cost', 'tools.log-levels', 'tools.traceparent', 'tools.timestamp', 'tools.crawler-view']);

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

it('leads the converter with both directions and shows every FAQ it marks up', function () {
    $content = (string) get(route('tools.timestamp'))->assertOk()->getContent();

    expect($content)->toContain('<title>Unix timestamp converter: date to epoch and back');

    preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $content, $blocks);
    $faq = collect($blocks[1])
        ->map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
        ->firstWhere('@type', 'FAQPage');

    expect($faq['mainEntity'])->not->toBeEmpty();

    foreach ($faq['mainEntity'] as $question) {
        expect($content)
            ->toContain('<h3>'.e($question['name']).'</h3>')
            ->toContain('<p>'.e($question['acceptedAnswer']['text']).'</p>');
    }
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
