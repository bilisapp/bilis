<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One HTTP(S) check (specs/uptime.md). `target_key` is the hash of the
     * request definition: identical requests from different projects are
     * probed once and fanned out on ingest, and a project cannot hold the
     * same request twice. `headers` holds credentials as often as not, so it
     * is written through the `encrypted:array` cast. The `last_*` columns are
     * the evaluator's latest reading, kept so the list never has to query
     * ClickHouse for a row's response time.
     */
    public function up(): void
    {
        Schema::create('uptime_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('url');
            $table->string('method', 8)->default('GET');
            $table->text('headers')->nullable();
            $table->text('body')->nullable();
            $table->json('validations');
            $table->unsignedSmallInteger('interval')->default(60);
            $table->boolean('follow_redirects')->default(true);
            $table->boolean('enabled')->default(true);
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('muted_until')->nullable();
            $table->string('target_key', 64);
            $table->string('state', 16)->default('unknown');
            $table->timestamp('state_changed_at')->nullable();
            $table->json('failing_regions')->nullable();
            $table->timestamp('tls_expires_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->float('last_response_ms')->nullable();
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'target_key']);
            $table->index('target_key');
            $table->index(['enabled', 'state']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uptime_checks');
    }
};
