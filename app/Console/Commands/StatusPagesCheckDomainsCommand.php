<?php

namespace App\Console\Commands;

use App\Models\StatusPageDomain;
use App\Services\StatusPages\Domains\DomainSettings;
use App\Services\StatusPages\Domains\DomainVerifier;
use Illuminate\Console\Command;
use Throwable;

/**
 * Check the custom domains that are due, longest waiting first. Each check is
 * a few DNS lookups and one https request with short timeouts, so a tick stops
 * after its budget and the rest are first in line a minute later.
 */
class StatusPagesCheckDomainsCommand extends Command
{
    private const BUDGET_SECONDS = 40;

    /**
     * @var string
     */
    protected $signature = 'status-pages:check-domains';

    /**
     * @var string
     */
    protected $description = 'Verify the custom domains of public status pages';

    public function handle(DomainVerifier $verifier): int
    {
        if (! DomainSettings::enabled()) {
            $this->components->info('Custom domains are not configured (status_pages.domains).');

            return self::SUCCESS;
        }

        $deadline = microtime(true) + self::BUDGET_SECONDS;
        $checked = 0;

        $due = StatusPageDomain::query()
            ->where('next_check_at', '<=', now())
            ->whereHas('page', fn ($query) => $query->whereHas('team'))
            ->orderBy('next_check_at')
            ->limit(200)
            ->get();

        foreach ($due as $domain) {
            if (microtime(true) > $deadline) {
                break;
            }

            try {
                $verifier->check($domain);
                $checked++;
            } catch (Throwable $exception) {
                report($exception);
                // Not back at the head of the queue on the next tick.
                $domain->newQuery()->whereKey($domain->id)->update(['next_check_at' => now()->addMinutes(10)]);
            }
        }

        $this->components->info("Checked {$checked} of {$due->count()} due domains.");

        return self::SUCCESS;
    }
}
