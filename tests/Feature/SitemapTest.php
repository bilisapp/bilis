<?php

declare(strict_types=1);

use App\Services\Blog\BlogRepository;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Localization\PublicMenu;
use App\Services\Tools\ToolCatalog;

use function Pest\Laravel\get;

/**
 * Every `<url>` of the sitemap, as its address and last change.
 *
 * @return array<string, string|null>
 */
function sitemapUrls(string $path = '/sitemap.xml'): array
{
    $document = new DOMDocument;
    $document->loadXML((string) get($path)->assertOk()->getContent());

    $urls = [];

    foreach ($document->getElementsByTagName('url') as $url) {
        $loc = (string) $url->getElementsByTagName('loc')->item(0)?->textContent;
        $urls[$loc] = $url->getElementsByTagName('lastmod')->item(0)?->textContent;
    }

    return $urls;
}

it('lists the tools and the glossary', function () {
    $urls = sitemapUrls();

    foreach (ToolCatalog::all() as $tool) {
        expect($urls)->toHaveKey(route($tool['route']));
    }

    expect($urls)->toHaveKey(route('glossary.index'));

    foreach (app(GlossaryRepository::class)->entries() as $entry) {
        expect($urls)->toHaveKey($entry->url(), $entry->updated?->toDateString());
    }
});

it('lists every feature page', function () {
    $urls = sitemapUrls();

    foreach (array_merge(...array_values(PublicMenu::features())) as $feature) {
        expect($urls)->toHaveKey(route($feature['page']));
    }
});

it('leaves out the docs redirect but keeps the pages', function () {
    expect(sitemapUrls())
        ->not->toHaveKey(route('docs.index'))
        ->toHaveKey(route('docs.show', ['section' => 'getting-started', 'page' => 'overview']));
});

it('gives a last change only to pages that declare one', function () {
    $urls = sitemapUrls();

    foreach (app(BlogRepository::class)->posts() as $post) {
        expect($urls[$post->url()])->toBe($post->lastChanged()->toDateString());
    }

    expect($urls[route('home')])->toBeNull()
        ->and($urls[route('pricing')])->toBeNull();
});

it('builds every address on the configured origin, not the request host', function () {
    config(['app.url' => 'https://logs.example.com']);

    $urls = array_keys(sitemapUrls('http://attacker.test/sitemap.xml'));

    expect($urls)->toContain('https://logs.example.com', 'https://logs.example.com/pricing')
        ->each->toStartWith('https://logs.example.com');

    get('http://attacker.test/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: https://logs.example.com/sitemap.xml', false);
});

it('lets every crawler in', function () {
    expect(get('/robots.txt')->assertOk()->getContent())
        ->toContain("User-agent: *\nDisallow:\n")
        ->not->toContain('Disallow: /');
});
