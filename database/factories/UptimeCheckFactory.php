<?php

namespace Database\Factories;

use App\Enums\UptimeState;
use App\Models\Project;
use App\Models\UptimeCheck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UptimeCheck>
 */
class UptimeCheckFactory extends Factory
{
    /**
     * Define the model's default state: a plain GET of a health endpoint,
     * every minute, not yet judged.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->unique()->words(2, true),
            'url' => 'https://'.fake()->unique()->domainName().'/health',
            'method' => 'GET',
            'headers' => null,
            'body' => null,
            'validations' => [],
            'interval' => 60,
            'follow_redirects' => true,
            'enabled' => true,
        ];
    }

    /**
     * A check the evaluator has judged down.
     */
    public function down(): static
    {
        return $this->state(fn (): array => [
            'state' => UptimeState::Down,
            'state_changed_at' => now(),
        ]);
    }

    /**
     * A paused check.
     */
    public function paused(): static
    {
        return $this->state(fn (): array => ['enabled' => false, 'paused_at' => now()]);
    }
}
