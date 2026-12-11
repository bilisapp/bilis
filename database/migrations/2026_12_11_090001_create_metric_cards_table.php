<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One saved metric chart: the explorer's query without its window. A null
     * `project_id` is every project of the team, so a deleted project takes
     * its cards with it rather than silently widening them. `project_id` is
     * indexed because neither PostgreSQL nor SQLite indexes a referencing
     * column on its own, and that cascade would scan the table.
     */
    public function up(): void
    {
        Schema::create('metric_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('metric');
            $table->string('service')->nullable();
            $table->json('filters');
            $table->string('group_by')->nullable();
            $table->string('aggregation', 8)->default('avg');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'name']);
            $table->index('project_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metric_cards');
    }
};
