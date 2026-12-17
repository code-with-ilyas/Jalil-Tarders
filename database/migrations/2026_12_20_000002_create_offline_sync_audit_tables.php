<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Main Offline Phase 4 — sync history/audit.
 *
 * offline_devices: har browser/device jo offline istemal karta hai
 * (client-side generated device_id). offline_sync_logs: har sync
 * batch ka record (kitne ops aye, kitne sync/duplicate/review/error).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 64);
            $table->string('label', 120)->nullable();
            $table->string('source', 16)->default('main'); // main | driver
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_snapshot_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id', 'source'], 'offline_devices_user_device_source_unique');
            $table->index(['tenant_id', 'last_seen_at']);
        });

        Schema::create('offline_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 64)->nullable();
            $table->string('device_label', 120)->nullable();
            $table->string('source', 16)->default('main'); // main | driver
            $table->unsignedInteger('ops_count')->default(0);
            $table->unsignedInteger('synced_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sync_logs');
        Schema::dropIfExists('offline_devices');
    }
};
