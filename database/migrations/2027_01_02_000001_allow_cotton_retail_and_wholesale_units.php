<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cotton Wholesale Only aur Cotton Retail Only dono entries ek hi tenant
     * mein reh saken. Purani unique sirf tenant+code par thi, is liye dusri
     * Cotton entry save nahi hoti thi. Ab unique tenant+code+type par hai.
     * Migration dobara chale to bhi error nahi ayega.
     */
    public function up(): void
    {
        if (!Schema::hasTable('units') || !Schema::hasColumn('units', 'code') || !Schema::hasColumn('units', 'applies_to')) {
            return;
        }

        foreach (['units_tenant_code_unique', 'units_code_unique'] as $oldIndex) {
            try {
                Schema::table('units', function (Blueprint $table) use ($oldIndex) {
                    $table->dropUnique($oldIndex);
                });
            } catch (\Throwable $e) {
                // Index pehle se nahi hai ya pehle hi change ho chuka hai.
            }
        }

        try {
            Schema::table('units', function (Blueprint $table) {
                if (Schema::hasColumn('units', 'tenant_id')) {
                    $table->unique(['tenant_id', 'code', 'applies_to'], 'units_tenant_code_type_unique');
                } else {
                    $table->unique(['code', 'applies_to'], 'units_code_type_unique');
                }
            });
        } catch (\Throwable $e) {
            // Nayi unique pehle se mojood hai.
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('units')) {
            return;
        }

        // Purani unique wapas lagane se pehle Retail Cotton entry hatani hogi,
        // warna ek tenant mein code cotton do dafa reh jayega.
        DB::table('units')->where('code', 'cotton')->where('applies_to', 'retail')->delete();

        foreach (['units_tenant_code_type_unique', 'units_code_type_unique'] as $newIndex) {
            try {
                Schema::table('units', function (Blueprint $table) use ($newIndex) {
                    $table->dropUnique($newIndex);
                });
            } catch (\Throwable $e) {
                // Index mojood nahi.
            }
        }

        try {
            Schema::table('units', function (Blueprint $table) {
                if (Schema::hasColumn('units', 'tenant_id')) {
                    $table->unique(['tenant_id', 'code'], 'units_tenant_code_unique');
                } else {
                    $table->unique('code', 'units_code_unique');
                }
            });
        } catch (\Throwable $e) {
            // Purani unique pehle se mojood hai.
        }
    }
};
