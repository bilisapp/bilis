<?php

declare(strict_types=1);

use App\Services\Blog\BlogRepository;
use App\Services\Docs\DocsRepository;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Tools\ToolCatalog;

use function Pest\Laravel\get;

it('follows the llms.txt shape', function () {
    $text = (string) get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->getContent();

    expect($text)->toStartWith('# '.config('app.name')."\n\n> ")
        ->and(preg_match_all('/^# /m', $text))->toBe(1)
        // A missing translation would print its key.
        ->and($text)->not->toMatch('/\[(tools|public)\//');

    // Under a heading there is nothing but links.
    foreach (array_slice(explode("\n## ", $text), 1) as $section) {
        foreach (array_filter(array_slice(explode("\n", $section), 1)) as $line) {
            expect($line)->toMatch('/^- \[.+\]\(https?:\/\/[^)]+\)(: .+)?$/');
        }
    }
});

it('links every docs page, tool, term and published post', function () {
    $text = (string) get('/llms.txt')->assertOk()->getContent();

    foreach (app(DocsRepository::class)->sections() as $section) {
        foreach ($section->pages as $page) {
            expect($text)->toContain('('.$page->markdownUrl().')');
        }
    }

    foreach (ToolCatalog::all() as $tool) {
        expect($text)->toContain('('.route($tool['route']).')');
    }

    foreach (app(GlossaryRepository::class)->entries() as $entry) {
        expect($text)->toContain('('.$entry->url().')');
    }

    foreach (app(BlogRepository::class)->posts() as $post) {
        expect($text)->toContain('('.$post->url().')');
    }

    expect($text)->toContain('('.route('pricing').')')
        ->toContain('('.route('compare.datadog').')');
});

it('states the licence and the configured limits', function () {
    config(['plans.free.events_per_day' => 123_456]);

    expect(get('/llms.txt')->assertOk()->getContent())
        ->toContain('source-available under FSL-1.1-ALv2')
        ->toContain('123,456 log records and spans a day')
        ->toContain('gRPC is not supported')
        ->toContain('no replication and no built-in backup');
});

it('builds every link on the configured origin', function () {
    config(['app.url' => 'https://logs.example.com']);

    expect(get('http://attacker.test/llms.txt')->assertOk()->getContent())
        ->toContain('(https://logs.example.com/pricing)')
        ->not->toContain('attacker.test');
});
