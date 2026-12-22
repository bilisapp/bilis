<?php

use App\Services\Logs\LogSearchParser;
use App\Services\Logs\LogSearchSyntaxError;

/*
 * The docs page against the parser it describes: an example that does not
 * parse, or an error worded differently, fails here rather than in front of a
 * reader.
 */
beforeEach(function () {
    $this->page = (string) file_get_contents(resource_path('docs/reference/log-search.md'));
});

test('the page is published and linked from where people meet log search', function () {
    $this->get(route('docs.show', ['section' => 'reference', 'page' => 'log-search']))
        ->assertOk()
        ->assertSee('Log search');

    foreach (['docs/getting-started/overview.md', 'docs/ingestion/sentry.md', 'docs/reference/limits-and-behavior.md'] as $path) {
        expect((string) file_get_contents(resource_path($path)))->toContain('/docs/reference/log-search');
    }

    $this->get(route('features.logs'))->assertOk()->assertSee(route('docs.show', ['section' => 'reference', 'page' => 'log-search']));
});

test('every example on the page is a query Bilis can read', function () {
    preg_match_all('/```text\n(.*?)```/s', $this->page, $blocks);
    // The first column of "You type" tables and the last of the filter table.
    preg_match_all('/^\| `([^`]+)` +\| (?!Add|Write|Use|Remove|Compare|Paste|Combine)/m', $this->page, $typed);
    preg_match_all('/\| `([^`]+)` +\|$/m', $this->page, $examples);

    $queries = array_filter(
        [...explode("\n", implode('', $blocks[1])), ...$typed[1], ...$examples[1]],
        // Bare filter names (`service:`) head the filter table.
        fn (string $query): bool => $query !== '' && ! str_ends_with($query, ':'),
    );

    expect(count($queries))->toBeGreaterThan(25);

    foreach ($queries as $query) {
        expect(LogSearchParser::parse($query))->not->toBeEmpty();
    }
});

test('every error is documented in the words the parser uses', function (string $query) {
    try {
        LogSearchParser::parse($query);
    } catch (LogSearchSyntaxError $error) {
        expect($this->page)->toContain('`'.$error->getMessage().'`');

        return;
    }

    $this->fail("{$query} was read.");
})->with([
    '"open',
    'service: api',
    'level:loud',
    'service:>api',
    'level:>warn,error',
    '@http.status_code:>=5xx',
    'trace:abc',
    implode(' ', array_fill(0, LogSearchParser::MAX_TERMS + 1, 'word')),
]);
