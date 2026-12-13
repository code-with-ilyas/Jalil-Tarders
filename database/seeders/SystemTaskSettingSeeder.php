<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\SystemTaskSetting;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class SystemTaskSettingSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'jalil-traders')->first();
        $branch = $tenant
            ? Branch::where('tenant_id', $tenant->id)->where('is_primary', true)->first()
            : null;

        $tasks = [
            [
                'name'     => 'Daily Report Email',
                'command'  => 'send:daily-report-email',
                'frequency' => 'daily',
                'run_time' => '00:00:00',
            ],
            [
                'name'     => 'Daily Push Notification',
                'command'  => 'send:daily-report',
                'frequency' => 'daily',
                'run_time' => '22:00:00',
            ],
            [
                'name'     => 'Automatic Database Backup',
                'command'  => 'backup:daily',
                'frequency' => 'daily',
                'run_time' => '00:00:00',
            ],
            [
                'name'         => 'Monthly Stock Report',
                'command'      => 'stock:generate-monthly-report',
                'frequency'    => 'monthly',
                'run_time'     => '00:05:00',
                'day_of_month' => 1,
            ],
        ];

        foreach ($tasks as $task) {
            SystemTaskSetting::withoutGlobalScope('tenant')->updateOrCreate(
                [
                    'tenant_id' => $tenant?->id,
                    'command'   => $task['command'],
                ],
                array_merge($task, [
                    'tenant_id'  => $tenant?->id,
                    'branch_id'  => $branch?->id,
                    'is_enabled' => true,
                    'timezone'   => 'Asia/Karachi',
                ])
            );
        }
    }
}