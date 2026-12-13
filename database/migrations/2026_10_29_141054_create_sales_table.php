<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            
            // Customer jise bikri hui
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            
            // Kahan se bikri hui (Warehouse ya Vehicle)
            $table->foreignId('location_id')->constrained('locations')->onDelete('cascade');
            
            // Retail ya Wholesale
            $table->enum('type', ['retail', 'wholesale']); 
            
            $table->decimal('total_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            
            // Kis user ne sale ki
            $table->foreignId('created_by')->constrained('users');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};