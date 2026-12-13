<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('owner_name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->enum('mode', ['single', 'multiple'])->default('single');
            $table->unsignedInteger('branch_limit')->nullable(); // null = Unlimited in multiple mode
            $table->boolean('is_active')->default(true);
            $table->enum('subscription_type', ['lifetime', 'expiring'])->default('lifetime');
            $table->decimal('subscription_amount', 12, 2)->default(0);
            $table->timestamp('subscription_starts_at')->nullable();
            $table->timestamp('subscription_expires_at')->nullable();
            $table->unsignedSmallInteger('grace_days')->default(7);
            $table->json('enabled_modules')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
