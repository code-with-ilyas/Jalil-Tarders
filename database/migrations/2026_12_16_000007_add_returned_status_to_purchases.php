<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Purchases status mein 'returned' add karein — jab poori purchase
     * supplier ko wapas ho jaye to status 'paid' ki bajaye 'returned' dikhe.
     * MySQL par MODIFY, SQLite par enum change (Phase 1 wala pattern).
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE purchases MODIFY status ENUM('unpaid','partial','paid','returned') NOT NULL DEFAULT 'unpaid'");
        } else {
            Schema::table('purchases', function (Blueprint $table) {
                $table->enum('status', ['unpaid', 'partial', 'paid', 'returned'])->default('unpaid')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE purchases MODIFY status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid'");
        } else {
            Schema::table('purchases', function (Blueprint $table) {
                $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid')->change();
            });
        }
    }
};
