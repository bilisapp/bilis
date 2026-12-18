<?php

use App\Services\Logs\LogSearchParser;
use App\Services\Logs\LogSearchSyntaxError;
use App\Services\Logs\LogSearchTerm;

/*
 * The grammar, as one list of cases the browser's parser runs too
 * (resources/js/lib/__tests__/logQuery.test.ts). A case that passes here and
 * fails there is a query the field colours one way and the server reads another.
 */
dataset('log searches', function () {
    $cases = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/log-search/cases.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach ($cases as $index => $case) {
        yield "#{$index} {$case['query']}" => [$case];
    }
});

test('a query is read into its terms, or refused with a reason', function (array $case) {
    $error = null;
    $terms = [];

    try {
        $terms = array_map(fn (LogSearchTerm $term): array => $term->toArray(), LogSearchParser::parse($case['query']));
    } catch (LogSearchSyntaxError $exception) {
        $error = $exception->getMessage();
    }

    expect(['terms' => $terms, 'error' => $error])->toBe(['terms' => $case['terms'], 'error' => $case['error']]);
})->with('log searches');
