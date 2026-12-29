<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Purchase automatic stock: item par product_id (dropdown se select)
 * aur purchase par stock_applied flag.
 *
 * Purani purchases ka stock_applied false rahega — un ka stock pehle hi
 * manual dala ja chuka hai, is liye edit/delete par dobara plus/minus
 * nahi hoga (stock double nahi hoga). Nayi purchases true hongi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_items', 'product_id')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->foreignId('product_id')->nullable()->after('purchase_id')
                    ->constrained('products')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('purchases', 'stock_applied')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->boolean('stock_applied')->default(false)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_items', 'product_id')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_id');
            });
        }

        if (Schema::hasColumn('purchases', 'stock_applied')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropColumn('stock_applied');
            });
        }
    }
};
