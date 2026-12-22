<?php

namespace Database\Factories;

use App\Models\StatusPage;
use App\Models\StatusPageDomain;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StatusPageDomain>
 */
class StatusPageDomainFactory extends Factory
{
    /**
     * Define the model's default state: added, nothing proven.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status_page_id' => StatusPage::factory(),
            'host' => 'status.'.fake()->unique()->domainName(),
            'token' => Str::lower(Str::random(32)),
            'next_check_at' => now(),
        ];
    }

    /**
     * DNS is proven and Traefik routes it; no certificate yet.
     */
    public function verified(): static
    {
        return $this->state(fn (): array => ['verified_at' => now()])
            ->afterMaking(function (StatusPageDomain $domain): void {
                $domain->verified_host = $domain->host;
            });
    }

    /**
     * Serving visitors over https.
     */
    public function live(): static
    {
        return $this->verified()->state(fn (): array => ['live_at' => now()]);
    }
}
