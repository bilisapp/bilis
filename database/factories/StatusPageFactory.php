<?php

namespace Database\Factories;

use App\Models\StatusPage;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusPage>
 */
class StatusPageFactory extends Factory
{
    /**
     * Define the model's default state: a published page with no checks.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(2),
            'homepage_url' => null,
            'published' => true,
            'show_response_times' => true,
        ];
    }

    /**
     * A page only its team can see.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => ['published' => false]);
    }
}
