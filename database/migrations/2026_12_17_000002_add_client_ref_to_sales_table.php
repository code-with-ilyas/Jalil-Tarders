<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 1 — offline sale ki idempotency key.
     *
     * Client har offline sale ko ek client_ref deta hai. Sync dobara
     * try ho (net gir jaye, app band ho jaye) to (tenant_id, client_ref)
     * unique hone ki wajah se duplicate sale nahi banti — server
     * purani sale ko 'duplicate' keh kar wapas bhej deta hai.
     * Online sales ke liye client_ref null rehta hai (unique index
     * nulls ko allow karta hai, SQLite aur MySQL dono par).
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'client_ref')) {
                $table->string('client_ref', 100)->nullable()->after('invoice_no');
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unique(['tenant_id', 'client_ref'], 'sales_tenant_client_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique('sales_tenant_client_ref_unique');
        });

        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'client_ref')) {
                $table->dropColumn('client_ref');
            }
        });
    }
};
