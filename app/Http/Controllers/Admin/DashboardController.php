<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $tenants = Tenant::withCount(['branches', 'users'])->latest()->get();

        $totalClients       = $tenants->count();
        $activeClients      = $tenants->where('is_active', true)->count();
        $suspendedClients   = $tenants->where('is_active', false)->count();
        $singleBranchCount  = $tenants->where('mode', 'single')->count();
        $multiBranchCount   = $tenants->where('mode', 'multiple')->count();
        $totalBranches      = Branch::count();
        $totalTenantUsers   = User::whereNotNull('tenant_id')->count();
        $totalRevenue       = (float) $tenants->sum('subscription_amount');

        $graceAlerts = $tenants->filter(fn (Tenant $t) => $t->isInGracePeriod());
        $expiringSoonAlerts = $tenants->filter(fn (Tenant $t) => $t->isExpiringSoon(7));
        $expiredAlerts = $tenants->filter(fn (Tenant $t) => $t->isHardExpired());

        $recentTenants = $tenants->take(10);
        $offlinePwaEnabled = SiteSetting::isDriverOfflineEnabled();
        $mainOfflineEnabled = SiteSetting::isMainOfflineEnabled();

        return view('admin.dashboard', compact(
            'totalClients',
            'activeClients',
            'suspendedClients',
            'singleBranchCount',
            'multiBranchCount',
            'totalBranches',
            'totalTenantUsers',
            'totalRevenue',
            'graceAlerts',
            'expiringSoonAlerts',
            'expiredAlerts',
            'recentTenants',
            'offlinePwaEnabled',
            'mainOfflineEnabled'
        ));
    }

    public function toggleOfflinePwa()
    {
        $next = !SiteSetting::isDriverOfflineEnabled();
        SiteSetting::setDriverOfflineEnabled($next);

        return back()->with(
            'success',
            $next
                ? 'Driver Offline Mode (PWA & Auto-Sync) ON kar diya gaya hai!'
                : 'Driver Offline Mode (PWA & Auto-Sync) OFF kar diya gaya hai.'
        );
    }

    public function toggleMainOfflinePwa()
    {
        $next = !SiteSetting::isMainOfflineEnabled();
        SiteSetting::setMainOfflineEnabled($next);

        return back()->with(
            'success',
            $next
                ? 'Main Offline Mode (POS & Office Sync) ON kar diya gaya hai! Note: har client ke liye uska Offline Mode module bhi ON karna hoga.'
                : 'Main Offline Mode (POS & Office Sync) OFF kar diya gaya hai.'
        );
    }

    public function downloadBackup()
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'platform'    => SiteSetting::getPlatformBrand()['full_name'],
            'tenants'     => Tenant::with(['branches', 'users:id,tenant_id,branch_id,name,email,phone,is_active'])->get()->toArray(),
            'site_settings' => Schema::hasTable('site_settings') ? SiteSetting::all()->toArray() : [],
            'operational_records' => [],
        ];

        $tables = [
            'warehouses', 'locations', 'units', 'categories', 'products',
            'stocks', 'stock_assignments', 'vehicles', 'customers', 'sales',
            'sale_returns', 'payments', 'suppliers', 'purchases', 'purchase_payments',
            'expenses', 'backups', 'monthly_stock_reports', 'system_task_settings',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $payload['operational_records'][$table] = DB::table($table)->get()->toArray();
            }
        }

        $filename = 'saas-platform-backup-' . now()->format('Y-m-d_His') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }
}
