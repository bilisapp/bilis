<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Mint a token for a new uptime probe. Prints the plaintext once — it goes
 * into the probe's own environment — and the `BILIS_UPTIME_PROBES` entry
 * carrying only its sha256. Nothing is stored.
 */
class UptimeProbeTokenCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'uptime:probe-token {name : A unique name for the probe, e.g. eu-1} {region : The region it votes for, e.g. eu-west} {--shard=0 : This probe\'s shard} {--shards=1 : How many shards the region is split into}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mint a token for an uptime probe and print its BILIS_UPTIME_PROBES entry';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $region = (string) $this->argument('region');
        $shard = max(0, (int) $this->option('shard'));
        $shards = max(1, (int) $this->option('shards'));

        foreach (['name' => $name, 'region' => $region] as $field => $value) {
            if (preg_match('/^[a-z0-9][a-z0-9._-]{0,62}$/', $value) !== 1) {
                $this->components->error("The {$field} must be lowercase letters, digits, dots, dashes or underscores.");

                return self::FAILURE;
            }
        }

        if ($shard >= $shards) {
            $this->components->error('--shard must be below --shards.');

            return self::FAILURE;
        }

        $token = 'bilisprobe_'.Str::random(48);

        $this->line('Probe token (set BILIS_PROBE_TOKEN on the probe; shown once):');
        $this->line($token);
        $this->newLine();
        $this->line('Add to BILIS_UPTIME_PROBES on Bilis (comma separated):');
        $this->line(sprintf('%s:%s:%d:%d:%s', $name, $region, $shard, $shards, hash('sha256', $token)));

        return self::SUCCESS;
    }
}
