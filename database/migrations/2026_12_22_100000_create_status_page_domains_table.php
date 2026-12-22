<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A status page's custom domain. Anyone may type any `host`, so it is not
     * unique; `verified_host` is the same name once DNS proved it, and only
     * one page can hold that.
     */
    public function up(): void
    {
        Schema::create('status_page_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_page_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('host');
            $table->string('verified_host')->nullable()->unique();
            $table->string('token', 64);
            $table->string('problem', 32)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('live_at')->nullable();
            $table->timestamp('failing_since')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable()->index();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_page_domains');
    }
};
