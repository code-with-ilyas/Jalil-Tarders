<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_task_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('command')->unique();
            $table->boolean('is_enabled')->default(true);
            $table->enum('frequency', ['daily', 'monthly'])->default('daily');
            $table->time('run_time')->default('00:00:00');
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->string('timezone')->default('Asia/Karachi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_task_settings');
    }
};