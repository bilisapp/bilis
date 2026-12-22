<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A public status page (specs/status-pages.md). The slug is unique across
     * teams because it is the public address, and short enough to be a DNS
     * label, so it can also become a hostname.
     */
    public function up(): void
    {
        Schema::create('status_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 63)->unique();
            $table->text('homepage_url')->nullable();
            $table->boolean('published')->default(false);
            $table->boolean('show_response_times')->default(true);
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('team_id');
        });

        Schema::create('status_page_uptime_check', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uptime_check_id')->index()->constrained()->cascadeOnDelete();
            $table->string('public_name');
            $table->unsignedSmallInteger('position')->default(0);

            $table->unique(['status_page_id', 'uptime_check_id']);
        });

        Schema::create('status_page_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uptime_incident_id')->index()->constrained()->cascadeOnDelete();
            $table->string('author')->nullable();
            $table->text('body');
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status_page_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_page_updates');
        Schema::dropIfExists('status_page_uptime_check');
        Schema::dropIfExists('status_pages');
    }
};
