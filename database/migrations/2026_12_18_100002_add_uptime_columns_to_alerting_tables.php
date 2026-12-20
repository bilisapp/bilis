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
     * The data step turns uptime events on for every "Team email" channel the
     * provisioner already created, but only where that channel still exists:
     * a team that deleted it does not get it back.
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

        DB::table('notification_channels')
            ->where('name', 'Team email')
            ->where('type', 'email')
            ->whereIn('team_id', DB::table('teams')->select('id')->whereNotNull('alerting_provisioned_at'))
            ->update(['uptime_events' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alert_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uptime_check_id');
        });

        Schema::table('notification_channels', function (Blueprint $table) {
            $table->dropColumn('uptime_events');
        });
    }
};
