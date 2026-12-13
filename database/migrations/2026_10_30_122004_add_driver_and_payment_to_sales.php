<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('location_id')->constrained('users')->nullOnDelete();
            $table->enum('payment_type', ['cash', 'credit', 'partial'])->default('cash')->after('due_amount');
            $table->boolean('is_driver_sale')->default(false)->after('payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['driver_id']);
            $table->dropColumn(['driver_id', 'payment_type', 'is_driver_sale']);
        });
    }
};