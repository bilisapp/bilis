<?php

declare(strict_types=1);

use App\Services\Markdown\MarkdownRenderer;
use Tests\TestCase;

uses(TestCase::class);

function renderedImage(string $source): string
{
    return app(MarkdownRenderer::class)->render("![A screenshot]({$source})")->html;
}

it('loads images lazily and reserves the size of a local one', function (string $source) {
    [$width, $height] = (array) getimagesize(public_path('og.png'));

    expect(renderedImage($source))
        ->toContain('loading="lazy"')
        ->toContain('decoding="async"')
        ->toContain('width="'.$width.'"')
        ->toContain('height="'.$height.'"')
        ->toContain('src="'.$source.'"')
        ->toContain('alt="A screenshot"');
})->with(['/og.png', '/og.png?v=2', '/%6Fg.png']);

it('leaves an image it cannot or must not measure without dimensions', function (string $source) {
    expect(renderedImage($source))
        ->toContain('loading="lazy"')
        ->not->toContain('width=')
        ->not->toContain('height=');
})->with([
    'remote' => 'https://example.com/og.png',
    'protocol-relative' => '//example.com/og.png',
    'missing' => '/no-such-image.png',
    'page-relative' => 'og.png',
    'a directory' => '/build',
    'not an image' => '/index.php',
    'null byte' => '/og.png%00',
    'outside public' => '/../tests/tmp-outside.png',
    'encoded traversal' => '/%2e%2e/tests/tmp-outside.png',
]);

beforeEach(fn () => copy(public_path('og.png'), base_path('tests/tmp-outside.png')));
afterEach(fn () => unlink(base_path('tests/tmp-outside.png')));
