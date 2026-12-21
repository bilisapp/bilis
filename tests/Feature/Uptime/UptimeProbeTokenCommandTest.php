<?php

use App\Services\Uptime\UptimeProbes;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    config(['uptime.probes' => [
        ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('a', 64)],
    ]]);
});

it('prints a token and an entry that authenticates it', function () {
    expect(Artisan::call('uptime:probe-token', ['name' => 'us-1', 'region' => 'us-east', '--shard' => '1', '--shards' => '2']))->toBe(0);

    $output = Artisan::output();
    preg_match('/^bilisprobe_\w+$/m', $output, $token);
    preg_match('/^us-1:us-east:1:2:([0-9a-f]{64})$/m', $output, $entry);

    config(['uptime.probes' => [
        ['name' => 'us-1', 'region' => 'us-east', 'shard' => 1, 'shards' => 2, 'token_hash' => $entry[1] ?? ''],
    ]]);

    expect(app(UptimeProbes::class)->findByToken($token[0] ?? '')?->name)->toBe('us-1');
});

it('refuses input it would otherwise have to change', function (array $arguments, string $message) {
    $this->artisan('uptime:probe-token', ['name' => 'us-1', 'region' => 'us-east', ...$arguments])
        ->expectsOutputToContain($message)
        ->doesntExpectOutputToContain('bilisprobe_')
        ->assertFailed();
})->with([
    'an uppercase name' => [['name' => 'US-1'], 'The name must be'],
    'a colon in the region' => [['region' => 'us:east'], 'The region must be'],
    'a trailing newline' => [['name' => "us-1\n"], 'The name must be'],
    'a negative shard' => [['--shard' => '-1'], '--shard must be a whole number'],
    'a word for shards' => [['--shards' => 'two'], '--shards must be a whole number'],
    'no shards' => [['--shards' => '0'], '--shard must be below --shards'],
    'a shard past the last' => [['--shard' => '2', '--shards' => '2'], '--shard must be below --shards'],
    'a name already configured' => [['name' => 'eu-1'], 'A probe named eu-1 is already'],
]);

it('warns when another probe already runs the same shard', function () {
    $this->artisan('uptime:probe-token', ['name' => 'eu-2', 'region' => 'eu-west'])
        ->expectsOutputToContain('eu-1 already runs shard 0 of 1 in eu-west')
        ->assertSuccessful();
});
