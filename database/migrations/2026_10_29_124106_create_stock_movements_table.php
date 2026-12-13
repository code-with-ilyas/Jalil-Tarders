<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            
            // Kahan se aaya (Agar transfer hai)
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->onDelete('cascade');
            
            // Kahan gaya (Agar transfer hai)
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->onDelete('cascade');
            
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            
            // Kitna maal move hua
            $table->decimal('quantity', 15, 2); 
            
            // Movement ka Type: manual_in, manual_out, transfer, assignment, sale, return
            $table->string('type'); 
            
            // Reference (Kis sale ya assignment ke tehat hua)
            $table->string('reference_type')->nullable(); 
            $table->unsignedBigInteger('reference_id')->nullable(); 
            
            // Kisi ne kiya
            $table->foreignId('created_by')->nullable()->constrained('users');
            
            // Notes (agar koi ho)
            $table->text('notes')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};