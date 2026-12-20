<?php

namespace App\Console\Commands;

use App\Services\Uptime\UptimeEvaluator;
use App\Services\Uptime\UptimeProbes;
use Illuminate\Console\Command;
use Throwable;

/**
 * One uptime tick: judge every enabled check from its probes' latest runs
 * (specs/uptime.md, "Evaluator"). Scheduled every minute; the work is one
 * ClickHouse read plus app-database writes, so it runs inline rather than
 * fanning out jobs.
 */
class UptimeEvaluateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'uptime:evaluate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Judge every uptime check from its probes\' latest runs';

    public function handle(UptimeEvaluator $evaluator, UptimeProbes $probes): int
    {
        if (! (bool) config('uptime.enabled', true)) {
            $this->components->info('Uptime evaluation is turned off (uptime.enabled).');

            return self::SUCCESS;
        }

        try {
            $result = $evaluator->evaluate();
        } catch (Throwable $exception) {
            report($exception);
            $this->components->error('Uptime evaluation failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        foreach ($probes->coverageProblems() as $region => $problem) {
            $this->components->warn("Region {$region}: {$problem}. Some targets are never checked from it.");
        }

        if ($result['skipped']) {
            $this->components->warn(sprintf(
                'ClickHouse could not answer for %d check%s; they keep their state until the next tick.',
                $result['unread'],
                $result['unread'] === 1 ? '' : 's',
            ));
        }

        $this->components->info(sprintf(
            'Judged %d check%s: %d changed state, %d event%s recorded.',
            $result['checks'],
            $result['checks'] === 1 ? '' : 's',
            $result['changed'],
            $result['events'],
            $result['events'] === 1 ? '' : 's',
        ));

        return self::SUCCESS;
    }
}
