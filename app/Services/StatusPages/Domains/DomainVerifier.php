<?php

namespace App\Services\StatusPages\Domains;

use App\Enums\StatusPageDomainProblem as Problem;
use App\Models\StatusPageDomain;
use App\Models\Team;
use App\Models\User;
use App\Notifications\StatusPageDomainSwitchedOff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Moves one custom domain along: pending → verified (DNS proves it, Traefik
 * starts routing it) → live (https answers with the page), and back when the
 * customer's DNS changes (specs/status-pages.md, "Custom domains").
 */
class DomainVerifier
{
    public function __construct(
        private readonly DomainDns $dns,
        private readonly DomainProbe $probe,
    ) {}

    public function check(StatusPageDomain $domain): void
    {
        $now = Carbon::now();
        $problem = $this->dnsProblem($domain);
        $domain->checked_at = $now;

        if ($problem === null && $domain->verified_at === null && ! $this->claim($domain)) {
            $problem = Problem::Taken;
        }

        if ($problem === null) {
            $domain->failing_since = null;
            $serves = $this->probe->serves($domain);
            $domain->live_at = $serves ? ($domain->live_at ?? $now) : null;
            $domain->problem = $serves ? null : Problem::NoCertificate;
        } elseif ($domain->verified_at === null) {
            // A switched-off domain keeps saying so until its records are back.
            $domain->problem = $domain->problem === Problem::SwitchedOff ? Problem::SwitchedOff : $problem;
        } elseif ($problem !== Problem::LookupFailed) {
            $domain->problem = $problem;
            $domain->failing_since ??= $now;

            if ($domain->failing_since->copy()->addHours((int) config('status_pages.domains.grace_hours'))->lessThanOrEqualTo($now)) {
                $this->release($domain);
                $this->tell($domain);
            }
        }

        $domain->next_check_at = $this->nextCheck($domain, $now);
        $domain->save();
    }

    private function dnsProblem(StatusPageDomain $domain): ?Problem
    {
        return $this->ownershipProblem($domain) ?? $this->pointingProblem($domain->host);
    }

    private function ownershipProblem(StatusPageDomain $domain): ?Problem
    {
        $records = $this->dns->txt($domain->recordName());

        return match (true) {
            $records === null => Problem::LookupFailed,
            in_array($domain->recordValue(), array_map(trim(...), $records), true) => null,
            default => Problem::NotOwned,
        };
    }

    /**
     * A CNAME to our target, or, where the DNS provider flattens it, nothing
     * but our target's own addresses.
     */
    private function pointingProblem(string $host): ?Problem
    {
        $cname = $this->dns->cname($host);

        if ($cname !== null && in_array(DomainSettings::target(), $cname, true)) {
            return null;
        }

        $addresses = $this->dns->addresses($host);
        $ours = $this->dns->addresses(DomainSettings::target());

        if ($cname === null || $addresses === null || $ours === null || $ours === []) {
            return Problem::LookupFailed;
        }

        return $addresses !== [] && array_diff($addresses, $ours) === [] ? null : Problem::NotPointing;
    }

    /**
     * Take the name, which only one page can hold. A page that held it and no
     * longer has its ownership record (or its team) loses it at once: the DNS is now under
     * the control of whoever added ours.
     */
    private function claim(StatusPageDomain $domain): bool
    {
        $holder = StatusPageDomain::query()->where('verified_host', $domain->host)->whereKeyNot($domain->id)->first();

        if ($holder !== null) {
            if ($this->team($holder) !== null && $this->ownershipProblem($holder) !== Problem::NotOwned) {
                return false;
            }

            $this->release($holder);
            $holder->next_check_at = null;
            $holder->save();
            $this->tell($holder);
        }

        try {
            $domain->verified_host = $domain->host;
            $domain->verified_at = Carbon::now();
            $domain->save();
        } catch (UniqueConstraintViolationException) {
            $domain->verified_host = null;
            $domain->verified_at = null;

            return false;
        }

        return true;
    }

    private function release(StatusPageDomain $domain): void
    {
        $domain->verified_host = null;
        $domain->verified_at = null;
        $domain->live_at = null;
        $domain->failing_since = null;
        $domain->problem = Problem::SwitchedOff;
    }

    /**
     * Tell the person who added the domain and the team's owner.
     */
    private function tell(StatusPageDomain $domain): void
    {
        $team = $this->team($domain);

        if ($team === null) {
            return;
        }

        $wanted = [$domain->created_by, $team->owner()?->getKey()];
        $people = $team->members()->get()->filter(fn (User $user): bool => in_array($user->id, $wanted, true));

        Notification::send($people, new StatusPageDomainSwitchedOff($domain->host, $domain->page->id, $domain->page->name, $team->slug));
    }

    /**
     * Null once the team is deleted, which leaves its pages behind.
     */
    private function team(StatusPageDomain $domain): ?Team
    {
        return Team::query()->find($domain->page->team_id);
    }

    /**
     * Often while somebody is likely waiting, hourly once it works, never for
     * a domain nobody finished setting up or that was switched off.
     */
    private function nextCheck(StatusPageDomain $domain, Carbon $now): ?Carbon
    {
        if ($domain->live_at !== null) {
            return $now->copy()->addHour();
        }

        $since = $domain->verified_at ?? $domain->created_at ?? $now;

        if ($domain->verified_at === null && ($domain->problem === Problem::SwitchedOff
            || $since->copy()->addDays((int) config('status_pages.domains.pending_days'))->lessThan($now))) {
            return null;
        }

        return $since->copy()->addHour()->greaterThan($now) ? $now->copy()->addMinute() : $now->copy()->addMinutes(10);
    }
}
