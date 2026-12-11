<?php

namespace Database\Factories;

use App\Models\MetricCard;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MetricCard>
 */
class MetricCardFactory extends Factory
{
    /**
     * Define the model's default state: a memory gauge over every project.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'project_id' => null,
            'name' => fake()->unique()->words(3, true),
            'metric' => 'process.memory.usage',
            'service' => null,
            'filters' => [],
            'group_by' => null,
            'aggregation' => 'avg',
            'created_by' => null,
        ];
    }
}
