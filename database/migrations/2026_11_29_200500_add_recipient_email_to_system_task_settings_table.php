<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('system_task_settings', 'recipient_email')) {
            Schema::table('system_task_settings', function (Blueprint $table) {
                $table->string('recipient_email')->nullable()->after('command');
            });
        }

        // Seed existing email task with current daily_report_email if present
        $fallbackEmail = DB::table('site_settings')
            ->where('key', 'daily_report_email')
            ->value('value') ?: 'net3ilyas@gmail.com';

        DB::table('system_task_settings')
            ->where('command', 'send:daily-report-email')
            ->whereNull('recipient_email')
            ->update(['recipient_email' => $fallbackEmail]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('system_task_settings', 'recipient_email')) {
            Schema::table('system_task_settings', function (Blueprint $table) {
                $table->dropColumn('recipient_email');
            });
        }
    }
};
