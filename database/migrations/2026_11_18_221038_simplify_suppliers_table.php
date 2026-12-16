<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'purchase_no', 'supplier_invoice_no', 'purchase_date', 'items_description',
            'total_amount', 'paid_amount', 'due_amount', 'status',
            'payment_method', 'payment_reference', 'payment_sent_at',
        ];

        // SQLite column drop karne se pehle us column ke indexes drop karna zaroori hai
        // (MySQL index khud drop kar deta hai, SQLite error deta hai)
        foreach (Schema::getIndexes('suppliers') as $index) {
            if (array_intersect($index['columns'], $columns)) {
                Schema::table('suppliers', function (Blueprint $table) use ($index) {
                    $table->dropIndex($index['name']);
                });
            }
        }

        Schema::table('suppliers', function (Blueprint $table) use ($columns) {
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
