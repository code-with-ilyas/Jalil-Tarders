<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Warehouse A, Car 1, Shop X
            $table->enum('type', ['warehouse', 'vehicle', 'shop']); // Type of location
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->onDelete('cascade'); // Agar type warehouse hai
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};