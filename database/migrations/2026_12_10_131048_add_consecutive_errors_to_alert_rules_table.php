<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Failed evaluations since the rule's last good one. `health` goes `err`
     * on the first; the `rule_error` event waits for the second in a row, so
     * one overloaded read is not a notification.
     */
    public function up(): void
    {
        Schema::table('alert_rules', function (Blueprint $table) {
            $table->unsignedInteger('consecutive_errors')->default(0)->after('last_error');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alert_rules', function (Blueprint $table) {
            $table->dropColumn('consecutive_errors');
        });
    }
};
