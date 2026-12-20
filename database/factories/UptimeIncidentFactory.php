<?php

namespace Database\Factories;

use App\Enums\UptimeCause;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UptimeIncident>
 */
class UptimeIncidentFactory extends Factory
{
    /**
     * Define the model's default state: a closed ten-minute outage an hour ago.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uptime_check_id' => UptimeCheck::factory(),
            'started_at' => now()->subHour(),
            'ended_at' => now()->subMinutes(50),
            'cause' => UptimeCause::Status,
            'regions' => ['eu-west', 'us-east'],
            'status_code' => 503,
            'error_message' => 'HTTP 503',
        ];
    }

    /**
     * An incident still open.
     */
    public function open(): static
    {
        return $this->state(fn (): array => ['ended_at' => null]);
    }
}
