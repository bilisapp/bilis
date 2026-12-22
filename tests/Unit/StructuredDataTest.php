<?php

declare(strict_types=1);

use App\Services\Seo\StructuredData;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['app.url' => 'https://logs.example.com/']);
});

it('builds every node on the configured origin', function () {
    $nodes = [
        ...StructuredData::site(),
        StructuredData::software('Logs, traces and metrics.'),
        StructuredData::faq([['q' => 'Is it free?', 'a' => 'Yes.']]),
        StructuredData::breadcrumbs([['name' => 'Home', 'url' => StructuredData::url()]]),
    ];

    $parsed = json_decode(json_encode($nodes, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);

    expect($parsed)->toHaveCount(5);

    foreach ($parsed as $node) {
        expect($node['@type'])->toBeString()->not->toBeEmpty()
            ->and($node['@id'])->toStartWith('https://logs.example.com');
    }

    expect(array_unique(array_column($parsed, '@id')))->toHaveCount(5);
});

it('names the contact address but not the company behind bilis.app', function () {
    config(['legal.contact.general' => 'ops@example.com']);

    $site = json_encode(StructuredData::site(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    expect(StructuredData::site()[0]['email'])->toBe('ops@example.com')
        ->and($site)->not->toContain((string) config('legal.operator.name'))
        ->and($site)->not->toContain((string) config('legal.operator.company_id'));
});

it('moves a request-host url onto the configured origin', function () {
    expect(StructuredData::canonical(url('/pricing')))->toBe('https://logs.example.com/pricing')
        ->and(StructuredData::canonical(url('/')))->toBe('https://logs.example.com')
        ->and(StructuredData::canonical('https://logs.example.com/blog'))->toBe('https://logs.example.com/blog');
});
