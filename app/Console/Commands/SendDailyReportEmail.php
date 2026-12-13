<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SiteSetting;
use App\Models\SystemTaskSetting;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendDailyReportEmail extends Command
{
    protected $signature = 'send:daily-report-email
                            {--tenant= : Send report for a specific tenant ID}
                            {--date= : Specific report date YYYY-MM-DD}';
    protected $description = 'Send automated daily sales and recovery report email';

    public function handle(): int
    {
        $tz = config('app.timezone', 'Asia/Karachi') ?: 'Asia/Karachi';

        if ($this->option('date')) {
            $reportDate = Carbon::parse((string) $this->option('date'), $tz)->startOfDay();
        } else {
            $nowTz = Carbon::now($tz);
            // When triggered around 12:00 AM midnight (00:00–04:59), report on the day that just ended
            $reportDate = $nowTz->hour < 5
                ? $nowTz->copy()->subDay()->startOfDay()
                : $nowTz->copy()->startOfDay();
        }

        $dateLabel = $reportDate->format('d M, Y');
        $dateStr   = $reportDate->toDateString();

        $tenantOpt = $this->option('tenant');
        if ($tenantOpt !== null && $tenantOpt !== '') {
            $tenantIds = [(int) $tenantOpt];
        } else {
            $activeTenants = Tenant::where('is_active', true)->pluck('id')->all();
            $tenantIds = !empty($activeTenants) ? $activeTenants : [null];
        }

        $hasError = false;

        foreach ($tenantIds as $tenantId) {
            $sentOk = $this->sendForTenant($tenantId, $dateStr, $dateLabel);
            if (!$sentOk) {
                $hasError = true;
            }
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }

    private function sendForTenant(?int $tenantId, string $dateStr, string $dateLabel): bool
    {
        $scopeTenant = function ($query) use ($tenantId) {
            return $tenantId !== null ? $query->where('tenant_id', $tenantId) : $query;
        };

        $totalSales    = (float) $scopeTenant(Sale::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->sum('total_amount');
        $totalPaid     = (float) $scopeTenant(Sale::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->sum('paid_amount');
        $totalDue      = (float) $scopeTenant(Sale::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->sum('due_amount');
        $totalInvoices = (int) $scopeTenant(Sale::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->count();

        $totalReturns = (float) $scopeTenant(SaleReturn::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->sum('total_return_amount');
        $returnCount  = (int) $scopeTenant(SaleReturn::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->count();

        $totalPaymentsReceived = (float) $scopeTenant(Payment::withoutGlobalScope('tenant')->whereDate('created_at', $dateStr))->sum('amount');
        $overallDue            = (float) $scopeTenant(Sale::withoutGlobalScope('tenant'))->sum('due_amount');

        $allUsers = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Driver', 'Shopkeeper', 'Admin']))
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->get();

        $userSales = $allUsers->map(function (User $user) use ($dateStr, $tenantId) {
            $sales = Sale::withoutGlobalScope('tenant')
                ->where('created_by', $user->id)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->whereDate('created_at', $dateStr)
                ->get();

            return [
                'name'          => $user->name,
                'role'          => $user->roles->first()->name ?? 'User',
                'invoice_count' => $sales->count(),
                'total_sales'   => $sales->sum('total_amount'),
            ];
        })->sortByDesc('total_sales');

        $topProducts = SaleItem::withoutGlobalScope('tenant')
            ->whereHas('sale', function ($q) use ($dateStr, $tenantId) {
                $q->withoutGlobalScope('tenant')
                  ->whereDate('created_at', $dateStr)
                  ->when($tenantId !== null, fn ($sq) => $sq->where('tenant_id', $tenantId));
            })
            ->select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total) as revenue'))
            ->groupBy('product_id')
            ->with(['product' => fn ($q) => $q->withoutGlobalScope('tenant')])
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $data = [
            'tenantId'              => $tenantId,
            'dateLabel'             => $dateLabel,
            'totalSales'            => $totalSales,
            'totalPaid'             => $totalPaid,
            'totalDue'              => $totalDue,
            'totalInvoices'         => $totalInvoices,
            'totalReturns'          => $totalReturns,
            'returnCount'           => $returnCount,
            'totalPaymentsReceived' => $totalPaymentsReceived,
            'overallDue'            => $overallDue,
            'userSales'             => $userSales,
            'topProducts'           => $topProducts,
        ];

        $brand = SiteSetting::brandContext($tenantId);
        $tenantSettings = SiteSetting::getForTenant($tenantId);
        $tenantModel = $tenantId ? Tenant::find($tenantId) : null;
        $taskEmail = trim((string) SystemTaskSetting::withoutGlobalScope('tenant')
            ->where('command', 'send:daily-report-email')
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->value('recipient_email'));

        $targetEmail = $taskEmail
            ?: trim((string) ($tenantSettings['daily_report_email'] ?? ''))
            ?: $brand['email']
            ?: ($tenantModel?->email)
            ?: User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Admin', 'Super Admin']))
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->value('email');

        if (!$targetEmail) {
            $this->error("❌ No recipient email configured for tenant " . ($tenantId ?? 'global') . ".");
            return false;
        }

        try {
            Mail::send('emails.daily-report', $data, function ($message) use ($targetEmail, $dateLabel, $brand) {
                $message->to($targetEmail)
                        ->subject("{$brand['full_name']} - Daily Report ({$dateLabel})");
            });

            logger()->info("Daily report email sent to {$targetEmail} ({$brand['full_name']} — {$dateLabel})");
            $this->info("✅ Email sent to {$targetEmail} ({$brand['full_name']} — {$dateLabel})");
            return true;
        } catch (\Throwable $e) {
            $this->error("❌ Failed sending to {$targetEmail}: " . $e->getMessage());
            logger()->error("Daily report email failed ({$targetEmail}): " . $e->getMessage());
            return false;
        }
    }
}