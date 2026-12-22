<?php

use Illuminate\Support\Facades\Vite;

/**
 * The public surfaces share one header, one footer and one <head>.
 *
 * The landing page, the docs, the blog, the features page and the styleguide
 * are built three different ways — Blade layouts, a Blade docs shell and an
 * Inertia root view — so the thing worth pinning is that a visitor moving
 * between them cannot tell.
 */
$surfaces = [
    'home' => fn () => route('home'),
    'features' => fn () => route('features'),
    'feature' => fn () => route('features.uptime'),
    'pricing' => fn () => route('pricing'),
    'contact' => fn () => route('contact.show'),
    'blog' => fn () => route('blog.index'),
    'docs' => fn () => route('docs.show', ['section' => 'getting-started', 'page' => 'overview']),
    'styleguide' => fn () => route('styleguide'),
    'tools' => fn () => route('tools.index'),
    'tool' => fn () => route('tools.timestamp'),
];

test('every public surface renders the shared header', function (string $name) use ($surfaces) {
    $page = $this->get($surfaces[$name]())->assertOk()->getContent();

    expect($page)
        // The animated mark, which only works because the logo is inline SVG.
        ->toContain('mark-live')
        ->toContain('data-mark-stripe')
        // The same four section links, in the same order.
        ->toContain(route('features'))
        ->toContain(route('pricing'))
        ->toContain(route('docs.index'))
        ->toContain(route('blog.index'));
})->with(array_keys($surfaces));

test('every public surface carries the menus, and they need no script', function (string $name) use ($surfaces) {
    $page = $this->get($surfaces[$name]())->assertOk()->getContent();

    foreach (['menu-main', 'menu-features', 'menu-learn'] as $menu) {
        // Two buttons open each submenu: the header's and the small-screen list's.
        expect($page)->toMatch('/<div id="'.$menu.'"\s+popover\s/')
            ->toContain('popovertarget="'.$menu.'"');
    }
})->with(array_keys($surfaces));

test('every public surface renders the shared footer', function (string $name) use ($surfaces) {
    $page = $this->get($surfaces[$name]())->assertOk()->getContent();

    expect($page)
        // The styleguide is a resource, so it lives in the footer.
        ->toContain(route('styleguide'))
        ->toContain(route('pricing'))
        ->toContain(route('contact.show'))
        ->toContain('href="'.route('tools.index').'"')
        ->toContain('href="'.route('glossary.index').'"')
        ->toContain(route('terms'))
        ->toContain(route('privacy'))
        ->toContain(config('legal.operator.name'));
})->with(array_keys($surfaces));

test('every public surface paints the same ground before its stylesheet', function (string $name) use ($surfaces) {
    // These must equal --background in each mode; see .ai/rules/css.md.
    $this->get($surfaces[$name]())
        ->assertOk()
        ->assertSee('background-color: hsl(225 20% 97%)', false)
        ->assertSee('background-color: hsl(225 14% 8%)', false)
        ->assertSee('content="#f6f7f9"', false)
        ->assertSee('content="#111317"', false);
})->with(array_keys($surfaces));

test('the styleguide is the only public surface that boots inertia', function () use ($surfaces) {
    foreach ($surfaces as $name => $url) {
        $page = $this->get($url())->assertOk()->getContent();

        expect(str_contains($page, 'data-page='))->toBe(
            $name === 'styleguide',
            "{$name} disagreed about booting Inertia",
        );
    }
});

test('public pages load the default typefaces and not the per-account one', function (string $name) use ($surfaces) {
    Vite::useHotFile(storage_path('framework/testing/not-a-hot-file'));

    expect($this->get($surfaces[$name]())->assertOk()->getContent())
        ->toContain('geist-400-normal')
        ->toContain('geist-mono-400-normal')
        ->not->toContain('ibm-plex-mono-');
})->with(array_keys($surfaces));

test('the styleguide and the app still load the typeface an account chose', function () {
    Vite::useHotFile(storage_path('framework/testing/not-a-hot-file'));

    expect($this->withUnencryptedCookie('font', 'ibm-plex-mono')->get(route('styleguide'))->assertOk()->getContent())
        ->toContain('data-font="ibm-plex-mono"')
        ->toContain('ibm-plex-mono-400-normal');

    expect($this->get(route('login'))->assertOk()->getContent())->toContain('ibm-plex-mono-400-normal');
});
