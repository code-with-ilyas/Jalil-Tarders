<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $columns = [
                'purchase_no', 'supplier_invoice_no', 'purchase_date', 'items_description',
                'total_amount', 'paid_amount', 'due_amount', 'status',
                'payment_method', 'payment_reference', 'payment_sent_at',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('suppliers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        // Optional — reverse if needed
    }
};