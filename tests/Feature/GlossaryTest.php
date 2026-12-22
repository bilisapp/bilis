<?php

use App\Services\Glossary\GlossaryEntry;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Seo\StructuredData;
use Illuminate\Support\Facades\File;

use function Pest\Laravel\get;

dataset('terms', [
    'distributed-tracing',
    'log-aggregation',
    'log-retention',
    'metric-cardinality',
    'metric-temporality',
    'opentelemetry-logs',
    'otlp',
    'percentile-latency',
    'span',
    'structured-logging',
]);

function glossaryEntry(string $slug): GlossaryEntry
{
    $entry = app(GlossaryRepository::class)->find($slug);

    expect($entry)->toBeInstanceOf(GlossaryEntry::class);

    return $entry;
}

/**
 * The visible text of a fragment, with entities decoded and spaces collapsed.
 */
function glossaryText(string $html): string
{
    $text = preg_replace('/<script\b.*?<\/script>/s', ' ', $html) ?? '';

    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)) ?? '');
}

/**
 * Every JSON-LD node on the page, keyed by its type.
 *
 * @return array<string, array<string, mixed>>
 */
function glossaryNodes(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);

    $nodes = [];

    foreach ($matches[1] as $json) {
        foreach (json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@graph'] as $node) {
            $nodes[$node['@type']] = $node;
        }
    }

    return $nodes;
}

function glossaryWordCount(string $text): int
{
    return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
}

it('publishes exactly the planned terms, in alphabetical order', function () {
    $slugs = array_map(fn (GlossaryEntry $entry): string => $entry->slug, app(GlossaryRepository::class)->entries());

    expect($slugs)->toBe([
        'distributed-tracing',
        'log-aggregation',
        'log-retention',
        'metric-cardinality',
        'metric-temporality',
        'opentelemetry-logs',
        'otlp',
        'percentile-latency',
        'span',
        'structured-logging',
    ]);
});

it('lists every term with its description on the index', function () {
    $response = get(route('glossary.index'))->assertOk();
    $nodes = glossaryNodes((string) $response->getContent());

    foreach (app(GlossaryRepository::class)->entries() as $entry) {
        $response->assertSee($entry->url(), false)->assertSee($entry->term)->assertSee($entry->description);
    }

    expect(substr_count((string) $response->getContent(), '<h1'))->toBe(1)
        ->and($nodes['DefinedTermSet']['@id'])->toBe(StructuredData::url('glossary').'#terms')
        ->and($nodes['DefinedTermSet']['inLanguage'])->toBe('en')
        ->and($nodes['DefinedTermSet']['hasDefinedTerm'])->toHaveCount(10)
        ->and($nodes['BreadcrumbList']['itemListElement'])->toHaveCount(2);
});

it('renders a term with its definition, table, sources and questions', function (string $slug) {
    $entry = glossaryEntry($slug);
    $response = get($entry->url())->assertOk();
    $content = html($response);

    expect(substr_count($content, '<h1'))->toBe(1)
        ->and($content)->toContain('<link rel="canonical" href="'.StructuredData::url('glossary/'.$slug).'">')
        ->and($content)->not->toContain('aria-current')
        ->and($content)->not->toContain('public/glossary.')
        ->and($content)->toMatch('/data-test="definition"><strong/')
        ->and($content)->toContain('<table>')
        ->and($content)->toContain('id="sources"');

    $sources = explode('id="sources"', app(GlossaryRepository::class)->render($entry)->html)[1];

    expect(substr_count($sources, 'href="https://'))->toBeGreaterThanOrEqual(2);
})->with('terms');

it('keeps every definition quotable and every entry the right length', function (string $slug) {
    $entry = glossaryEntry($slug);
    $prose = preg_replace(
        ['/<pre>.*?<\/pre>/s', '/<a [^>]*docs-anchor.*?<\/a>/s'],
        ' ',
        app(GlossaryRepository::class)->render($entry)->html,
    );

    expect(glossaryWordCount($entry->answer))->toBeBetween(40, 60)
        ->and(mb_strlen($entry->title))->toBeLessThanOrEqual(60)
        ->and(mb_strlen($entry->description))->toBeBetween(70, 160)
        ->and(glossaryWordCount(glossaryText((string) $prose)))->toBeBetween(400, 800)
        ->and($entry->updated)->not->toBeNull()
        ->and($entry->faq)->toHaveCount(3);

    foreach ($entry->faq as $question) {
        expect($question['q'])->toEndWith('?')
            ->and(glossaryWordCount($question['a']))->toBeBetween(25, 70);
    }
})->with('terms');

it('describes each term in structured data that matches the visible text', function (string $slug) {
    $entry = glossaryEntry($slug);
    $content = (string) get($entry->url())->getContent();
    $text = glossaryText($content);
    $nodes = glossaryNodes($content);

    expect($nodes['DefinedTerm']['name'])->toBe($entry->term)
        ->and($nodes['DefinedTerm']['description'])->toBe($entry->answer)
        ->and($nodes['DefinedTerm']['inDefinedTermSet'])->toBe(['@id' => StructuredData::url('glossary').'#terms'])
        ->and($nodes['DefinedTerm']['inLanguage'])->toBe('en')
        ->and($text)->toContain($entry->answer)
        ->and(array_column($nodes['BreadcrumbList']['itemListElement'], 'name'))->toBe(['Home', 'Glossary', $entry->term])
        ->and($nodes['FAQPage']['mainEntity'])->toHaveCount(3);

    foreach ($nodes['FAQPage']['mainEntity'] as $question) {
        expect($text)->toContain($question['name'])->toContain($question['acceptedAnswer']['text']);
    }
})->with('terms');

it('names related terms and resources that exist', function (string $slug) {
    $glossary = app(GlossaryRepository::class);
    $entry = glossaryEntry($slug);
    $response = get($entry->url());

    expect(count($entry->related))->toBeGreaterThanOrEqual(2)
        ->and($entry->related)->not->toContain($slug)
        ->and($glossary->related($entry))->toHaveCount(count($entry->related))
        ->and($entry->resources)->not->toBeEmpty();

    foreach ($entry->resources as $path) {
        $response->assertSee('href="'.url($path).'"', false);
    }
})->with('terms');

it('links only to glossary, tool and docs pages that answer', function () {
    $glossary = app(GlossaryRepository::class);
    $paths = [];

    foreach ($glossary->entries() as $entry) {
        preg_match_all('/href="(\/[^"]*)"/', $glossary->render($entry)->html, $matches);

        $internal = array_filter($matches[1], fn (string $href): bool => $href !== $entry->url());

        expect($internal)->not->toBeEmpty();

        foreach ([...$internal, ...$entry->resources] as $href) {
            expect($href)->toMatch('#^/(glossary|tools|docs)/#');

            $paths[$href] = true;
        }
    }

    foreach (array_keys($paths) as $href) {
        [$path, $fragment] = [...explode('#', $href, 2), null];

        $page = get($path);

        expect($page->status())->toBe(200, $href);

        if ($fragment !== null) {
            expect((string) $page->getContent())->toContain('id="'.$fragment.'"');
        }
    }
});

it('never calls Bilis open source', function () {
    foreach (File::allFiles(resource_path('glossary')) as $file) {
        expect($file->getContents())->not->toMatch('/open[- ]source/i', $file->getFilename());
    }
});

it('answers 404 for an unknown term', function () {
    get('/glossary/not-a-term')->assertNotFound();
    get('/glossary/_draft')->assertNotFound();
});

it('reads another locale from its own folder and never falls back to English', function () {
    $directory = storage_path('framework/testing/glossary-'.uniqid());

    File::makeDirectory($directory.'/de', recursive: true);
    File::put($directory.'/span.md', "---\nterm: Span\n---\n\nEnglish.\n");
    File::put($directory.'/otlp.md', "---\nterm: OTLP\n---\n\nEnglish.\n");
    File::put($directory.'/de/span.md', "---\nterm: Span (DE)\nrelated: otlp\n---\n\nDeutsch.\n");

    try {
        $glossary = new GlossaryRepository(new MarkdownRenderer, $directory);
        $german = $glossary->find('span', 'de');

        expect($glossary->entries())->toHaveCount(2)
            ->and($glossary->entries('de'))->toHaveCount(1)
            ->and($german?->term)->toBe('Span (DE)')
            ->and($german?->locale)->toBe('de')
            ->and($glossary->render($german)->html)->toContain('Deutsch.')
            ->and($glossary->related($german))->toBe([])
            ->and($glossary->find('otlp', 'de'))->toBeNull()
            ->and($glossary->entries('../de'))->toBe([]);
    } finally {
        File::deleteDirectory($directory);
    }
});
