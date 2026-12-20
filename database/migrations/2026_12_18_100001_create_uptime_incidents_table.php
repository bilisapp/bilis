<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One spell of a check being down: opened on the transition to `down`,
     * closed on the transition back to `up`. Uptime % for any period is
     * computed from this table, so 90 days works although the metrics behind
     * the response-time chart are kept for 30.
     */
    public function up(): void
    {
        Schema::create('uptime_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uptime_check_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('cause', 16);
            $table->json('regions');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['uptime_check_id', 'started_at']);
            $table->index(['uptime_check_id', 'ended_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uptime_incidents');
    }
};
