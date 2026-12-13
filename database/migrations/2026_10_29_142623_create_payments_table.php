<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            
            // Kis customer ne payment ki
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            
            // Agar kisi specific sale ka payment hai (Optional)
            $table->foreignId('sale_id')->nullable()->constrained('sales')->onDelete('set null');
            
            $table->decimal('amount', 15, 2);
            $table->string('payment_method'); // cash, bank, easypaisa, etc.
            $table->string('reference_no')->nullable(); // Transaction ID
            $table->text('notes')->nullable();
            
            // Kis user ne entry ki
            $table->foreignId('created_by')->constrained('users');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};