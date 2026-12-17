<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 2 — sync dedupe keys.
     *
     * Har offline op ka client_ref server par mehfooz hota hai taake
     * dobara sync (retry) par duplicate record na bane:
     *   purchases / purchase_payments / sale_returns / stock_assignments
     *     → unique (tenant_id, client_ref)
     *   stock_movements
     *     → stock_return / stock_adjustment ops ke movements par client_ref
     *       tag hota hai (aik op ke kai movements ho sakte hain, is liye
     *       sirf index hai, unique nahi — dedupe sync code check karta hai)
     * Online records par client_ref null rehta hai.
     */
    public function up(): void
    {
        foreach (['purchases', 'purchase_payments', 'sale_returns', 'stock_assignments'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->string('client_ref', 100)->nullable()->after('id');
                $t->unique(['tenant_id', 'client_ref'], $table . '_tenant_client_ref_unique');
            });
        }

        Schema::table('stock_movements', function (Blueprint $t) {
            $t->string('client_ref', 100)->nullable()->after('id');
            $t->index(['tenant_id', 'client_ref'], 'stock_movements_tenant_client_ref_idx');
        });
    }

    public function down(): void
    {
        foreach (['purchases', 'purchase_payments', 'sale_returns', 'stock_assignments'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropUnique($table . '_tenant_client_ref_unique');
                $t->dropColumn('client_ref');
            });
        }

        Schema::table('stock_movements', function (Blueprint $t) {
            $t->dropIndex('stock_movements_tenant_client_ref_idx');
            $t->dropColumn('client_ref');
        });
    }
};
