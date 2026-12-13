<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendDailyReportNotification extends Command
{
    protected $signature = 'send:daily-report {--tenant= : Send notification for a specific tenant ID}';
    protected $description = 'Daily report summary log aur push notification bhejein';

    public function handle(): int
    {
        $tenantOpt = $this->option('tenant');
        $tenantIds = ($tenantOpt !== null && $tenantOpt !== '')
            ? [(int) $tenantOpt]
            : (Tenant::where('is_active', true)->pluck('id')->all() ?: [null]);

        foreach ($tenantIds as $tenantId) {
            $this->notifyForTenant($tenantId);
        }

        return self::SUCCESS;
    }

    private function notifyForTenant(?int $tenantId): void
    {
        $tz = config('app.timezone', 'Asia/Karachi') ?: 'Asia/Karachi';
        $now = Carbon::now($tz);
        $reportDate = $now->hour < 5 ? $now->copy()->subDay() : $now->copy();
        $dateLabel = $reportDate->format('d M, Y');
        $dateStr   = $reportDate->toDateString();

        $brand = SiteSetting::brandContext($tenantId);

        $salesQuery = Sale::withoutGlobalScope('tenant')
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereDate('created_at', $dateStr);

        $totalSales    = (float) (clone $salesQuery)->sum('total_amount');
        $totalInvoices = (int) (clone $salesQuery)->count();

        $summaryMsg = "{$brand['full_name']} Daily Summary ({$dateLabel}): {$totalInvoices} bills, Rs. " . number_format($totalSales, 0) . " sales.";
        Log::info("Daily push notification summary: {$summaryMsg}");

        try {
            if (class_exists(ActivityLog::class)) {
                ActivityLog::create([
                    'tenant_id'   => $tenantId,
                    'user_id'     => null,
                    'action'      => 'daily_report_notification',
                    'description' => $summaryMsg,
                ]);
            }
        } catch (\Throwable $e) {
            // Do not fail command if activity_logs columns differ
        }

        $users = User::whereNotNull('fcm_token')
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->get();

        if ($users->isEmpty()) {
            $this->info("Summary logged ({$summaryMsg}). No browser FCM tokens registered.");
            return;
        }

        $tokens = $users->pluck('fcm_token')->toArray();
        $serverKey = config('services.firebase.server_key');

        if (!$serverKey || $serverKey === 'YOUR_SERVER_KEY_HERE') {
            $this->info("Summary logged ({$summaryMsg}). Set FIREBASE_SERVER_KEY in .env for browser push popups.");
            return;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'registration_ids' => $tokens,
                'notification' => [
                    'title' => "🏪 {$brand['full_name']} - Daily Report",
                    'body' => "{$totalInvoices} Bills | Rs. " . number_format($totalSales, 0) . " ({$dateLabel})",
                    'icon' => '/favicon.ico',
                ],
                'data' => [
                    'url' => route('dashboard'),
                ],
            ]);

            if ($response->successful()) {
                $this->info('✅ Push notification sent to ' . count($tokens) . ' users.');
            } else {
                $this->warn('⚠️ FCM response: ' . $response->body());
                Log::warning('FCM Warning: ' . $response->body());
            }
        } catch (\Throwable $e) {
            $this->warn('FCM Exception: ' . $e->getMessage());
            Log::warning('FCM Exception: ' . $e->getMessage());
        }
    }
}