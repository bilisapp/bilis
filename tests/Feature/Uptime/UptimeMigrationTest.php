<?php

use App\Models\NotificationChannel;
use App\Models\Team;
use Illuminate\Support\Facades\Schema;

/*
 * The one uptime migration with a data step, run back and forth: which
 * channel it turns uptime events on for, and that it can be rolled back.
 */
it('turns uptime events on for the provisioned channel, whatever it is called now', function () {
    $migration = require database_path('migrations/2026_12_18_100002_add_uptime_columns_to_alerting_tables.php');
    $provisionedAt = now()->subMonth()->startOfSecond();
    $channel = fn (Team $team, string $name, $createdAt): NotificationChannel => NotificationChannel::factory()
        ->for($team)->create(['name' => $name, 'type' => 'email', 'created_at' => $createdAt]);

    $renamed = Team::factory()->create();
    $renamed->forceFill(['alerting_provisioned_at' => $provisionedAt])->save();
    $provisioned = $channel($renamed, 'Everyone', $provisionedAt->copy()->addSecond());

    $deleted = Team::factory()->create();
    $deleted->forceFill(['alerting_provisioned_at' => $provisionedAt])->save();
    $namesake = $channel($deleted, 'Team email', $provisionedAt->copy()->addDays(3));

    $migration->down();

    expect(Schema::hasColumn('alert_events', 'uptime_check_id'))->toBeFalse()
        ->and(Schema::hasColumn('notification_channels', 'uptime_events'))->toBeFalse();

    $migration->up();

    expect(Schema::hasColumn('alert_events', 'uptime_check_id'))->toBeTrue()
        ->and($provisioned->fresh()->uptime_events)->toBeTrue()
        ->and($namesake->fresh()->uptime_events)->toBeFalse();
});
