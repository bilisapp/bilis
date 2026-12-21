<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Uptime events ride alerting's tables (specs/uptime.md, "Notifications"):
     * a channel opts in with `uptime_events`, the way `issue_events` works,
     * and an event names its check. The event keeps its row when the check is
     * deleted — history outlives what it is about, as it does for rules.
     *
     * The data step turns uptime events on for the "Team email" channel the
     * provisioner already created, but only where that channel still exists:
     * a team that deleted it does not get it back. The channel is recognised
     * by when it was made — the provisioner creates it as it stamps the team —
     * because its name is the team's to change.
     */
    public function up(): void
    {
        Schema::table('notification_channels', function (Blueprint $table) {
            $table->boolean('uptime_events')->default(false)->after('issue_events');
        });

        Schema::table('alert_events', function (Blueprint $table) {
            $table->foreignId('uptime_check_id')->nullable()->after('alert_instance_id')->constrained()->nullOnDelete();
            $table->index('uptime_check_id');
        });

        $provisioned = DB::table('notification_channels')
            ->join('teams', 'teams.id', '=', 'notification_channels.team_id')
            ->where('notification_channels.type', 'email')
            ->whereColumn('notification_channels.created_at', '>=', 'teams.alerting_provisioned_at')
            ->orderBy('notification_channels.id')
            ->get(['notification_channels.id', 'notification_channels.team_id', 'notification_channels.created_at', 'teams.alerting_provisioned_at'])
            ->unique('team_id')
            ->filter(fn (object $channel): bool => strtotime((string) $channel->created_at) - strtotime((string) $channel->alerting_provisioned_at) <= 5)
            ->pluck('id');

        foreach ($provisioned->chunk(500) as $ids) {
            DB::table('notification_channels')->whereIn('id', $ids)->update(['uptime_events' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alert_events', function (Blueprint $table) {
            $table->dropForeign(['uptime_check_id']);
            $table->dropIndex(['uptime_check_id']);
            $table->dropColumn('uptime_check_id');
        });

        Schema::table('notification_channels', function (Blueprint $table) {
            $table->dropColumn('uptime_events');
        });
    }
};
