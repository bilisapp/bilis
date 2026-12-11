<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Which cards are on which dashboards: one row per (dashboard, card)
     * pair. Order and width belong to the pair, so one card can be wide on
     * one dashboard and small on another.
     */
    public function up(): void
    {
        Schema::create('dashboard_metric_card', function (Blueprint $table) {
            $table->foreignId('dashboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_card_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('width', 8)->default('half');

            $table->primary(['dashboard_id', 'metric_card_id']);
            $table->index('metric_card_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_metric_card');
    }
};
