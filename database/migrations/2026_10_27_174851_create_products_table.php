<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique()->nullable();
            
            // Retail Unit (Liters, KG, Pcs)
            $table->string('unit')->default('liter'); 
            
            // Wholesale Unit (Cotton specific: KG, Bag, Box)
            $table->string('wholesale_unit')->default('cotton_kg'); 
            
            // Ek bag/box mein kitne KG hain (e.g., 1 bag = 50kg)
            $table->decimal('unit_size', 10, 2)->nullable(); 
            
            $table->string('category')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};