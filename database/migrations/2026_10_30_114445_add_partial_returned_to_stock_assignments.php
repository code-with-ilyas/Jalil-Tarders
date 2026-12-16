<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_assignments MODIFY COLUMN status ENUM('pending', 'completed', 'cancelled', 'returned', 'partial_returned') NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('stock_assignments', function (Blueprint $table) {
                $table->enum('status', ['pending', 'completed', 'cancelled', 'returned', 'partial_returned'])->default('pending')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_assignments MODIFY COLUMN status ENUM('pending', 'completed', 'cancelled', 'returned') NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('stock_assignments', function (Blueprint $table) {
                $table->enum('status', ['pending', 'completed', 'cancelled', 'returned'])->default('pending')->change();
            });
        }
    }
};
