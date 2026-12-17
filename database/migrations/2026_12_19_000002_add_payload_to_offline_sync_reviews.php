<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 3 — master data conflicts.
     *
     * offline_sync_reviews mein:
     *   - product_id nullable: master_conflict reviews product ke ilawa
     *     category/unit/warehouse/location/vehicle ke bhi ho sakte hain.
     *   - payload (JSON): master_conflict ke liye server values vs
     *     offline proposed values field-by-field, taake Admin Review
     *     mein side-by-side dikha kar faisla ho sake.
     */
    public function up(): void
    {
        Schema::table('offline_sync_reviews', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
            $table->json('payload')->nullable()->after('shortfall_qty');
        });
    }

    public function down(): void
    {
        Schema::table('offline_sync_reviews', function (Blueprint $table) {
            $table->dropColumn('payload');
        });

        Schema::table('offline_sync_reviews', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable(false)->change();
        });
    }
};
