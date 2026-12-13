<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();

            // Supplier Info
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            // Purchase Info (all in one)
            $table->string('purchase_no')->nullable();          // Internal ref
            $table->string('supplier_invoice_no')->nullable();  // Supplier's bill #
            $table->date('purchase_date')->nullable();
            $table->text('items_description')->nullable();      // Free text: "50kg sugar, 20kg rice..."
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');

            // Payment Info
            $table->enum('payment_method', ['cash', 'bank', 'cheque', 'online'])->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('payment_sent_at')->nullable();   // Email sent time

            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
            $table->index('email');
            $table->index('status');
            $table->index('purchase_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};