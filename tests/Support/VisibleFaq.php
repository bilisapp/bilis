<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Checks that a page shows the reader exactly the FAQ it publishes as data.
 */
class VisibleFaq
{
    public static function assertMatches(string $html, int $count): void
    {
        $entries = JsonLd::nodes($html)['FAQPage']['mainEntity'] ?? [];

        expect($entries)->toHaveCount($count)
            ->and($html)->not->toContain('<details')
            ->and(substr_count($html, '"@type":"FAQPage"'))->toBe(1);

        foreach ($entries as $entry) {
            expect($entry['name'])->toEndWith('?')
                ->and($html)->toContain('>'.e($entry['name']).'</dt>')
                ->toContain('>'.e($entry['acceptedAnswer']['text']).'</dd>')
                // An answer is quoted alone, so it has to be long enough to stand alone.
                ->and(str_word_count($entry['acceptedAnswer']['text']))->toBeGreaterThanOrEqual(25)->toBeLessThanOrEqual(80);
        }
    }
}
