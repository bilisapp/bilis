<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;
use function Pest\Laravel\get;

const INDEXNOW_TEST_KEY = '0123456789abcdef0123456789abcdef';

beforeEach(function () {
    Http::preventStrayRequests();

    config([
        'app.url' => 'https://bilis.example',
        'services.indexnow.key' => INDEXNOW_TEST_KEY,
        'services.indexnow.endpoint' => 'https://api.indexnow.org/indexnow',
    ]);
});

function fakeIndexNow(int $status = 200, string $keyFile = INDEXNOW_TEST_KEY): void
{
    Http::fake([
        'bilis.example/'.INDEXNOW_TEST_KEY.'.txt' => Http::response($keyFile),
        'bilis.example/sitemap.xml' => Http::response(
            '<urlset><url><loc>https://bilis.example</loc></url><url><loc>https://bilis.example/a?b=1&amp;c=2</loc></url></urlset>',
        ),
        'api.indexnow.org/*' => Http::response('', $status),
    ]);
}

function assertNothingSubmitted(): void
{
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
}

it('serves the key file and nothing for any other key', function () {
    $response = get('/'.INDEXNOW_TEST_KEY.'.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->assertHeaderMissing('Set-Cookie');

    expect($response->getContent())->toBe(INDEXNOW_TEST_KEY);

    get('/another-key-entirely.txt')->assertNotFound();
});

it('has no key file without a key', function () {
    config(['services.indexnow.key' => null]);

    get('/'.INDEXNOW_TEST_KEY.'.txt')->assertNotFound();
});

it('submits the named pages', function () {
    fakeIndexNow(202);

    artisan('indexnow:submit', ['urls' => ['/pricing', 'https://bilis.example/pricing', 'https://bilis.example/blog']])
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->data() === [
        'host' => 'bilis.example',
        'key' => INDEXNOW_TEST_KEY,
        'keyLocation' => 'https://bilis.example/'.INDEXNOW_TEST_KEY.'.txt',
        'urlList' => ['https://bilis.example/pricing', 'https://bilis.example/blog'],
    ]);
});

it('submits the whole sitemap', function () {
    fakeIndexNow();

    artisan('indexnow:submit', ['--all' => true])->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request['urlList'] === ['https://bilis.example', 'https://bilis.example/a?b=1&c=2']);
});

it('submits nothing when the request is unusable', function (array $arguments) {
    fakeIndexNow();

    artisan('indexnow:submit', $arguments)->assertFailed();

    assertNothingSubmitted();
})->with([
    'no pages' => [[]],
    'pages and --all' => [['urls' => ['/pricing'], '--all' => true]],
    'another host' => [['urls' => ['https://bilis.example.attacker.test/']]],
]);

it('submits nothing without a key or before the key file is live', function (?string $key, string $keyFile) {
    config(['services.indexnow.key' => $key]);
    fakeIndexNow(keyFile: $keyFile);

    artisan('indexnow:submit', ['--all' => true])->assertFailed();

    assertNothingSubmitted();
})->with([
    'no key' => [null, ''],
    'key file not deployed' => [INDEXNOW_TEST_KEY, '<html>'],
]);

it('fails when IndexNow refuses the submission', function () {
    fakeIndexNow(403);

    artisan('indexnow:submit', ['--all' => true])->assertFailed();
});
