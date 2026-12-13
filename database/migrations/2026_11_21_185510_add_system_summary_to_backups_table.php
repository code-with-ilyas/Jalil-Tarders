<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ Check karein ke column pehle se mojood hai ya nahi
        if (!Schema::hasColumn('backups', 'system_summary')) {
            Schema::table('backups', function (Blueprint $table) {
                // after() hata diya hai taake error na aaye
                $table->longText('system_summary')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('backups', 'system_summary')) {
            Schema::table('backups', function (Blueprint $table) {
                $table->dropColumn('system_summary');
            });
        }
    }
};