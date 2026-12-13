<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            if (!Schema::hasColumn('backups', 'sales_summary')) {
                $table->longText('sales_summary')->nullable();
            }
            if (!Schema::hasColumn('backups', 'products_summary')) {
                $table->longText('products_summary')->nullable();
            }
            if (!Schema::hasColumn('backups', 'system_summary')) {
                $table->longText('system_summary')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            $table->dropColumn(['sales_summary', 'products_summary', 'system_summary']);
        });
    }
};