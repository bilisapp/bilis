<?php

declare(strict_types=1);

use App\Http\Middleware\SetPublicLocale;
use App\Rules\TeamName;
use App\Services\Blog\BlogRepository;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Localization\PublicPages;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Tools\ToolText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\JsonLd;
use Tests\Support\Translations;

use function Pest\Laravel\get;

/**
 * Put a small blog and glossary on disk with one German translation of each,
 * so these tests do not depend on what the translators have finished.
 */
function translatedFixture(): void
{
    $directory = storage_path('framework/testing/localized-'.uniqid());

    $files = [
        'blog/2026-01-02-first.md' => "---\ntitle: First\ndescription: One.\n---\n\nEnglish. [Second](/blog/second)\n",
        'blog/2026-03-04-second.md' => "---\ntitle: Second\ndescription: Two.\n---\n\nEnglish.\n",
        'blog/de/2026-01-02-first.md' => "---\ntitle: Erster\ndescription: Eins.\nupdated: 2026-03-05\n---\n\n## Titel\n\nDeutsch. [Zweiter](/blog/second), [Span](/glossary/span#faq), [Werkzeug](/tools/log-levels?level=warn), [Doku](/docs/ingestion/traces), [fremd](https://example.com/tools).\n",
        'blog/de/2026-05-05-orphan.md' => "---\ntitle: Waise\n---\n\nOhne Original.\n",
        'glossary/span.md' => "---\nterm: Span\ntitle: What is a span?\ndescription: A span.\nanswer: A span.\n---\n\nEnglish.\n",
        'glossary/otlp.md' => "---\nterm: OTLP\ntitle: What is OTLP?\ndescription: OTLP.\nanswer: OTLP.\n---\n\nEnglish.\n",
        'glossary/de/span.md' => "---\nterm: Span\ntitle: Was ist ein Span?\ndescription: Ein Span.\nanswer: Ein Span.\nresources: /tools/traceparent, /docs/ingestion/traces\n---\n\nDeutsch.\n",
    ];

    foreach ($files as $name => $contents) {
        File::ensureDirectoryExists(dirname("{$directory}/{$name}"));
        File::put("{$directory}/{$name}", $contents);
    }

    app()->instance(BlogRepository::class, new BlogRepository(new MarkdownRenderer, $directory.'/blog'));
    app()->instance(GlossaryRepository::class, new GlossaryRepository(new MarkdownRenderer, $directory.'/glossary'));
}

afterEach(function () {
    foreach (File::glob(storage_path('framework/testing/localized-*')) as $directory) {
        File::deleteDirectory($directory);
    }
});

/**
 * The hreflang links in a page's head.
 *
 * @return array<string, string>
 */
function hreflangs(string $html): array
{
    preg_match_all('/<link rel="alternate"\s+hreflang="([^"]+)"\s+href="([^"]+)">/', $html, $matches);

    return array_combine($matches[1], $matches[2]);
}

/**
 * Every address in the sitemap with its language versions.
 *
 * @return array<string, array<string, string>>
 */
function sitemapAlternates(): array
{
    $document = new DOMDocument;
    $document->loadXML((string) get('/sitemap.xml')->assertOk()->getContent());
    $urls = [];

    foreach ($document->getElementsByTagName('url') as $url) {
        $alternates = [];

        foreach ($url->getElementsByTagNameNS('http://www.w3.org/1999/xhtml', 'link') as $link) {
            $alternates[$link->getAttribute('hreflang')] = $link->getAttribute('href');
        }

        $urls[(string) $url->getElementsByTagName('loc')->item(0)?->textContent] = $alternates;
    }

    return $urls;
}

it('serves each language from its own address', function (string $locale) {
    foreach (['home', 'pricing', 'tools.index', 'tools.timestamp'] as $page) {
        $url = route("{$locale}.{$page}");
        $html = (string) get($url)->assertOk()->assertSee('<html lang="'.$locale.'"', false)->getContent();

        expect($html)
            ->toMatch('#<link rel="canonical"\s+href="'.preg_quote($url, '#').'">#')
            ->toMatch('/og:locale"\s+content="'.config("locales.supported.{$locale}.og").'"/')
            ->and(hreflangs($html))->toHaveKeys(['en', 'es', 'de', 'fr', 'x-default'])
            ->and(hreflangs($html)[$locale])->toBe($url)
            ->and(hreflangs($html)['x-default'])->toBe(route($page));
    }
})->with(['es', 'de', 'fr']);

it('names the same language versions in the sitemap as on the page, both ways', function () {
    $urls = sitemapAlternates();

    foreach ($urls as $loc => $alternates) {
        if ($alternates === []) {
            continue;
        }

        expect(array_values($alternates))->toContain($loc)
            ->and($alternates)->toHaveKeys(['en', 'x-default'])
            ->and($alternates['x-default'])->toBe($alternates['en']);

        foreach ($alternates as $href) {
            expect($urls)->toHaveKey($href)
                ->and($urls[$href])->toBe($alternates);
        }

        expect(hreflangs((string) get($loc)->assertOk()->getContent()))->toBe($alternates);
    }

    expect(array_filter($urls))->not->toBeEmpty()
        ->and($urls[route('features')])->toBe([]);
});

it('gives an English-only page no hreflang and no language links', function () {
    $response = get(route('features'))->assertOk()->assertDontSee('data-test="languages"', false);

    expect(hreflangs((string) $response->getContent()))->toBe([]);
});

it('answers 404 for a page without a translation instead of English text', function () {
    translatedFixture();

    get('/de/blog/first')->assertOk()->assertSee('Deutsch.');
    get('/de/blog/second')->assertNotFound();
    get('/de/blog/orphan')->assertNotFound();
    get('/de/glossary/otlp')->assertNotFound();
    get('/de/glossary/no-such-term')->assertNotFound();
    get('/es/blog')->assertNotFound();
    get('/es/blog/feed.xml')->assertNotFound();
    get('/es/glossary')->assertNotFound();
    get('/de/features')->assertNotFound();
    get('/it')->assertNotFound();
});

it('follows config on which static pages exist', function () {
    config(['locales.pages' => [...config('locales.pages'), 'pricing' => ['es']]]);

    get('/de/pricing')->assertNotFound();
    get('/es/pricing')->assertOk();

    expect(public_route('pricing', locale: 'de'))->toBe(route('pricing'))
        ->and(array_keys(app(PublicPages::class)->alternates('pricing')))->toBe(['en', 'es', 'x-default']);
});

it('points the links of a translation at its own language, or says they are English', function () {
    translatedFixture();

    $html = (string) get('/de/blog/first')->assertOk()->getContent();

    expect($html)
        ->toContain('<a hreflang="en" href="/blog/second">')
        ->toContain('<a href="/de/glossary/span#faq">')
        ->toContain('<a href="/de/tools/log-levels?level=warn">')
        ->toContain('<a hreflang="en" href="/docs/ingestion/traces">')
        ->toContain('<a href="https://example.com/tools">')
        ->toContain('href="'.route('de.home').'"')
        ->toContain('href="'.route('features').'" hreflang="en"')
        ->toContain('5. Mär 2026');

    // The English post is untouched by any of it.
    expect((string) get('/blog/first')->getContent())->toContain('<a href="/blog/second">');
});

it('changes the links of a cached post when another page is translated', function () {
    translatedFixture();

    $before = app(PublicPages::class)->fingerprint('de');
    config(['locales.pages' => [...config('locales.pages'), 'tools.log-levels' => []]]);

    expect(app(PublicPages::class)->fingerprint('de'))->not->toBe($before)
        ->and((string) get('/de/blog/first')->getContent())->toContain('href="/tools/log-levels?level=warn"');
});

it('localizes links inside our own HTML and leaves other sites alone', function () {
    app()->setLocale('de');

    $html = '<a href="'.route('home').'" class="x">a</a> <a class="y" href="'.route('docs.index').'#z">b</a> <a href="https://example.com/">c</a> <a href="#d">d</a> <a href="/es">e</a>';

    expect((string) public_html($html))->toBe(
        '<a href="'.route('de.home').'" class="x">a</a> <a class="y" href="'.route('docs.index').'#z" hreflang="en">b</a> <a href="https://example.com/">c</a> <a href="#d">d</a> <a href="/es">e</a>',
    );

    app()->setLocale('en');

    expect((string) public_html($html))->toBe($html);
});

it('describes a translated page to search engines in its own language', function () {
    translatedFixture();

    $nodes = JsonLd::nodes((string) get('/de/glossary/span')->assertOk()->getContent());
    $term = $nodes['DefinedTerm'];
    $trail = $nodes['BreadcrumbList'];

    expect($term['inLanguage'])->toBe('de')
        ->and($term['url'])->toBe(route('de.glossary.show', ['term' => 'span']))
        ->and($term['inDefinedTermSet']['@id'])->toBe(route('de.glossary.index').'#terms')
        ->and(array_column($trail['itemListElement'], 'item'))->toBe([
            route('de.home'), route('de.glossary.index'), route('de.glossary.show', ['term' => 'span']),
        ])
        ->and($nodes['Organization']['@id'])->toBe(url('/').'/#organization');
});

it('publishes a feed per language, cacheable and without cookies', function () {
    translatedFixture();

    $response = get('/de/blog/feed.xml')->assertOk()->assertHeaderMissing('Set-Cookie');

    expect($response->headers->getCacheControlDirective('public'))->toBeTrue()
        ->and((string) $response->getContent())
        ->toContain('xml:lang="de"', route('de.blog.show', ['post' => 'first']), 'Erster')
        ->not->toContain('Second');
});

it('switches language with plain links and leaves the current page to the header', function () {
    $html = (string) get('/de/pricing')->assertOk()->getContent();

    preg_match('/<nav[^>]*data-test="languages">(.*?)<\/nav>/s', $html, $matches);

    expect($matches[1] ?? '')
        ->toMatch('#<a href="'.preg_quote(route('pricing'), '#').'"\s+hreflang="en"\s+lang="en"#')
        ->toMatch('#<a href="'.preg_quote(route('es.pricing'), '#').'"\s+hreflang="es"\s+lang="es"#')
        ->toMatch('#<a href="'.preg_quote(route('fr.pricing'), '#').'"\s+hreflang="fr"\s+lang="fr"#')
        ->not->toContain('href="'.route('de.pricing').'"')
        ->not->toContain('aria-current');
});

it('never redirects or guesses from the browser', function (string $path, string $locale) {
    get($path, ['Accept-Language' => 'de'])
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false);
})->with([['/', 'en'], ['/es', 'es'], ['/pricing', 'en']]);

it('labels English pages as English whatever the app locale', function (string $path) {
    app()->setLocale('de');

    get($path)->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee('Start free');

    expect(app()->getLocale())->toBe('de');
})->with(['/', '/pricing', '/blog', '/features', '/contact', '/terms', '/compare/datadog', '/docs/getting-started/overview', '/styleguide']);

it('writes the machine-readable files in English whatever the app locale', function () {
    $english = get('/llms.txt')->getContent();

    app()->setLocale('de');

    expect(get('/llms.txt')->getContent())->toBe($english)
        ->and($english)->toContain('[Español]('.route('es.home').')');
    get('/blog/feed.xml')->assertOk()->assertSee('xml:lang="en"', false);
});

it('puts the previous locale back after a request and after an exception', function () {
    get('/es/pricing')->assertOk();
    expect(app()->getLocale())->toBe('en');

    $middleware = app(SetPublicLocale::class);
    $failing = fn (): Response => throw new HttpException(500, 'served in '.app()->getLocale());

    expect(fn () => $middleware->handle(Request::create('/es'), $failing, 'es'))
        ->toThrow(HttpException::class, 'served in es');

    expect(app()->getLocale())->toBe('en');
});

it('keeps language prefixes and what slugs to them out of team names', function (string $name, bool $allowed) {
    expect(Validator::make(['name' => $name], ['name' => [new TeamName]])->passes())->toBe($allowed);
})->with([
    ['es', false], ['DE', false], ['fr', false], ['É.S', false], [' d-e ', true], ['Sign In', false], ['Español', true], ['Acme', true],
]);

it('registers every configured page in every language', function () {
    foreach (array_keys(config('locales.pages')) as $page) {
        foreach (PublicPages::supported() as $locale) {
            expect(Route::has(PublicPages::routeName($page, $locale)))->toBeTrue("{$locale} {$page}");
        }
    }
});

it('says large numbers the way each language does', function () {
    expect(ToolText::count(17_280_000))->toBe('17.3 million')
        ->and(ToolText::count(1_500_000_000))->toBe('1.50 billion');

    $words = ['es' => '/^1,50 mil millones$/u', 'de' => '/^1,50 (Milliarden|Mrd\.)$/u', 'fr' => '/^1,50 (milliards?|Md)$/u'];

    foreach (Translations::started() as $locale) {
        app()->setLocale($locale);

        expect(str_replace("\u{a0}", ' ', ToolText::count(1_500_000_000)))->toMatch($words[$locale]);
    }
});

it('submits a tool form to the page in the same language', function () {
    get('/fr/tools/timestamp-converter')->assertOk()
        ->assertSee('action="'.route('fr.tools.timestamp').'"', false);
});
