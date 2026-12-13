<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Hiace, Truck 1
            $table->string('plate_number')->unique(); // e.g., LEB-1234
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            
            // Har vehicle ki apni location hogi stock track karne ke liye
            $table->foreignId('location_id')->nullable()->constrained('locations')->onDelete('set null');
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};