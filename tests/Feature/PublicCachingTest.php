<?php

declare(strict_types=1);

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetPublicLocale;
use App\Models\User;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

$machineRoutes = [
    'robots' => '/robots.txt',
    'sitemap' => '/sitemap.xml',
    'llms' => '/llms.txt',
    'blog.feed' => '/blog/feed.xml',
    'docs.markdown' => '/docs/getting-started/overview.md',
];

it('serves machine-readable files without cookies and lets anyone cache them', function (string $path) {
    $response = get($path)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Set-Cookie');

    expect($response->headers->getCacheControlDirective('public'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('max-age'))->toBe('3600')
        ->and((string) $response->headers->get('Vary'))->not->toContain('X-Inertia');

    get($path, ['If-None-Match' => (string) $response->headers->get('ETag')])->assertStatus(304);
})->with($machineRoutes);

it('sends a signed-in visitor the same bytes as anyone else', function (string $path) {
    $anonymous = get($path)->getContent();

    expect(actingAs(User::factory()->create())->get($path)->getContent())->toBe($anonymous);
})->with($machineRoutes);

it('runs nothing but the locale, the security and cache headers on those routes', function (string $name) {
    // The router only learns its groups once the HTTP kernel has booted.
    get('/up')->assertOk();

    // A middleware added to the `web` group later has to be judged here too.
    $middleware = array_map(
        fn (string $class): string => Str::before($class, ':'),
        app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName($name)),
    );

    expect($middleware)->toEqualCanonicalizing([
        SecurityHeaders::class,
        SetPublicLocale::class,
        SubstituteBindings::class,
        SetCacheHeaders::class,
    ]);
})->with(array_keys($machineRoutes));

it('never makes a missing markdown page cacheable', function () {
    $response = get('/docs/getting-started/no-such-page.md')->assertNotFound();

    expect((string) $response->headers->get('Cache-Control'))->toContain('private')
        ->not->toContain('public');
});

it('keeps every page private', function (string $path) {
    $response = get($path)->assertOk();

    expect((string) $response->headers->get('Cache-Control'))->toContain('private')
        ->not->toContain('public')
        ->and($response->headers->getCookies())->not->toBeEmpty();
})->with([
    '/',
    '/pricing',
    '/tools/timestamp-converter',
    '/blog',
    '/docs/getting-started/overview',
    '/styleguide',
    '/login',
]);

it('leaves the installer throttled, and hands out no session with it', function () {
    get('/install.sh')
        ->assertOk()
        ->assertHeader('X-RateLimit-Limit', '60')
        ->assertHeaderMissing('Set-Cookie');
});

it('never lets the request host into a file others may be served from a cache', function (string $path) {
    config(['app.url' => 'https://bilis.example']);

    $content = (string) get('http://attacker.test'.$path)->assertOk()->getContent();

    expect($content)->not->toContain('attacker.test');
})->with($machineRoutes);
