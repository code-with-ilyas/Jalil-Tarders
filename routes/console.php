<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\SystemTaskSetting;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ==================================================
// SYSTEM TASK SETTINGS — DYNAMIC SCHEDULER
// ==================================================

// Default timezone
date_default_timezone_set('Asia/Karachi');

// Register automated tasks from database settings
try {

    SystemTaskSetting::withoutGlobalScope('tenant')
        ->where('is_enabled', true)
        ->get()
        ->each(function ($task) {

            $params = [];
            if (
                $task->tenant_id
                && in_array($task->command, [
                    'send:daily-report-email',
                    'send:daily-report',
                    'backup:daily',
                    'stock:generate-monthly-report',
                ], true)
            ) {
                $params['--tenant'] = (int) $task->tenant_id;
            }

            $event = Schedule::command($task->command, $params)
                ->timezone($task->timezone ?: 'Asia/Karachi');

            // Monthly task
            if ($task->frequency === 'monthly') {

                $event->monthlyOn(
                    (int) ($task->day_of_month ?: 1),
                    substr($task->run_time, 0, 5)
                );

            } else {

                // Daily task
                $event->dailyAt(
                    substr($task->run_time, 0, 5)
                );

            }

            // Prevent duplicate execution
            if (in_array($task->command, [
                'stock:generate-monthly-report',
                'send:daily-report-email',
                'send:daily-report',
                'backup:daily',
            ], true)) {
                $event->withoutOverlapping();
            }

        });

} catch (\Throwable $e) {

    logger()->error(
        'System task scheduler registration failed: ' . $e->getMessage()
    );

}
