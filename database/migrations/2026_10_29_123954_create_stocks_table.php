<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            // Location (Warehouse, Vehicle, Shop)
            $table->foreignId('location_id')->constrained('locations')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            
            // Total Quantity
            $table->decimal('quantity', 15, 2)->default(0); 
            
            // Reserved Quantity (Agar koi order pending ho)
            $table->decimal('reserved_quantity', 15, 2)->default(0); 
            
            $table->timestamps();
            
            // Ek location par ek product ka sirf ek record ho
            $table->unique(['location_id', 'product_id']); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};