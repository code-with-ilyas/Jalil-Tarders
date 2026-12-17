<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 2 — Admin Review types.
     *
     * Phase 1 mein sirf sale stock-short reviews thay. Phase 2 mein
     * review ki qisam (type) aur mutaliqa record ka reference bhi
     * mehfooz hota hai:
     *   stock_short        — offline sale par stock kam (Phase 1)
     *   assignment_short   — offline assignment par warehouse stock kam
     *   return_excess      — sale return quantity returnable se zyada
     *   stock_return_excess— stock return quantity remaining se zyada
     *   adjustment_short   — manual_out adjustment stock se zyada
     * requested/available/shortfall ka matlab har type mein wahi hai:
     * manga gaya / available tha / farq (review wala hissa).
     */
    public function up(): void
    {
        Schema::table('offline_sync_reviews', function (Blueprint $table) {
            $table->string('type', 40)->default('stock_short')->after('branch_id');
            $table->string('reference_type')->nullable()->after('sale_id');
            $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');

            $table->index(['tenant_id', 'type', 'status'], 'offline_reviews_tenant_type_status_idx');
            $table->index(['reference_type', 'reference_id'], 'offline_reviews_reference_idx');
        });
    }

    public function down(): void
    {
        Schema::table('offline_sync_reviews', function (Blueprint $table) {
            $table->dropIndex('offline_reviews_tenant_type_status_idx');
            $table->dropIndex('offline_reviews_reference_idx');
            $table->dropColumn(['type', 'reference_type', 'reference_id']);
        });
    }
};
