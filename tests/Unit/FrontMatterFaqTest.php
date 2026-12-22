<?php

declare(strict_types=1);

use App\Services\Markdown\FrontMatter;

it('reads a faq list beside the flat attributes', function () {
    $parsed = FrontMatter::parse(<<<'MD'
        ---
        title: A page
        faq:
          - q: Does it speak gRPC?
            a: No: HTTP only, and it says "no"
          - q: "Is it free?"
            a: 'Yes.'
          - q: Unanswered?
        order: 3
        ---

        Body.
        MD);

    expect($parsed['attributes'])->toBe(['title' => 'A page', 'order' => '3'])
        ->and($parsed['faq'])->toBe([
            ['q' => 'Does it speak gRPC?', 'a' => 'No: HTTP only, and it says "no"'],
            ['q' => 'Is it free?', 'a' => 'Yes.'],
        ])
        ->and(trim($parsed['body']))->toBe('Body.');
});

it('returns an empty faq when there is none', function () {
    expect(FrontMatter::parse("---\ntitle: A\n---\nBody")['faq'])->toBe([])
        ->and(FrontMatter::parse('Body')['faq'])->toBe([]);
});
