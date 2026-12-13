<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\StockAssignment;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DailyReportService
{
    /**
     * Build a complete daily operations (Roznamcha) dataset for a single date.
     */
    public function build(Carbon $date, ?int $branchId = null, ?int $tenantId = null): array
    {
        $tz      = config('app.timezone', 'Asia/Karachi') ?: 'Asia/Karachi';
        $day     = $date->copy()->timezone($tz);
        $start   = $day->copy()->startOfDay();
        $end     = $day->copy()->endOfDay();
        $dateStr = $day->toDateString();

        $scope = function (Builder $query, ?string $table = null) use ($branchId, $tenantId): Builder {
            $prefix = $table ? "{$table}." : '';

            if ($tenantId !== null) {
                $query->withoutGlobalScope('tenant')->where($prefix . 'tenant_id', $tenantId);
            }

            if ($branchId !== null) {
                $query->where($prefix . 'branch_id', $branchId);
            }

            return $query;
        };

        // 1. All Sales (split into Main System vs Drivers Side)
        $allSales = $scope(
            Sale::with(['customer', 'driver', 'creator', 'location', 'items.product'])
                ->whereBetween('created_at', [$start, $end])
                ->orderByDesc('created_at')
        )->get();

        $mainSales = $allSales
            ->filter(fn (Sale $sale) => $sale->driver_id === null && !$sale->is_driver_sale)
            ->values();

        $driverSales = $allSales
            ->filter(fn (Sale $sale) => $sale->driver_id !== null || $sale->is_driver_sale)
            ->values();

        // 2. Sale Returns
        $saleReturns = $scope(
            SaleReturn::with(['sale', 'customer', 'location', 'createdBy'])
                ->whereBetween('created_at', [$start, $end])
                ->orderByDesc('created_at')
        )->get();

        // 3. Customer / Baqaya Recoveries
        $payments = $scope(
            Payment::with(['customer', 'creator', 'receiver'])
                ->whereBetween('created_at', [$start, $end])
                ->orderByDesc('created_at')
        )->get();

        // 4. Purchases & Supplier Payments
        $purchases = $scope(
            Purchase::with(['supplier', 'createdBy'])
                ->whereDate('purchase_date', $dateStr)
                ->orderByDesc('created_at')
        )->get();

        $purchasePayments = $scope(
            PurchasePayment::with(['purchase', 'supplier', 'createdBy'])
                ->where(function (Builder $q) use ($start, $end) {
                    $q->whereBetween('paid_at', [$start, $end])
                        ->orWhere(function (Builder $sub) use ($start, $end) {
                            $sub->whereNull('paid_at')
                                ->whereBetween('created_at', [$start, $end]);
                        });
                })
                ->orderByDesc('paid_at')
                ->orderByDesc('created_at')
        )->get();

        // 5. Daily Expenses
        $expenses = $scope(
            Expense::with(['creator'])
                ->whereDate('expense_date', $dateStr)
                ->orderByDesc('created_at')
        )->get();

        // 6. Stock Assignments (Dispatches / Loads) & Stock Movements
        $stockAssignments = $scope(
            StockAssignment::with(['fromLocation', 'toLocation', 'vehicle.driver', 'items.product', 'createdBy'])
                ->whereDate('assignment_date', $dateStr)
                ->orderByDesc('created_at')
        )->get();

        $movementsBase = $scope(
            StockMovement::with(['fromLocation', 'toLocation', 'product'])
                ->whereBetween('created_at', [$start, $end])
        );
        $stockMovementsCount = (clone $movementsBase)->count();
        $stockMovements      = (clone $movementsBase)->orderByDesc('created_at')->limit(100)->get();

        // 7. Activity Audit Logs
        $activityBase = $scope(
            ActivityLog::whereBetween('created_at', [$start, $end])
        );
        $activityCount = (clone $activityBase)->count();
        $activityLogs  = (clone $activityBase)->orderByDesc('created_at')->limit(120)->get();

        // 8. Driver-by-driver Breakdown (Drivers Side Summary)
        $driverSummary = $this->buildDriverSummary(
            $driverSales,
            $payments,
            $stockAssignments,
            $branchId,
            $tenantId
        );

        // 9. Creator / Counter Staff Breakdown
        $staffBreakdown = $allSales
            ->groupBy(fn (Sale $sale) => $sale->created_by ?: 0)
            ->map(function (Collection $group) {
                /** @var Sale $first */
                $first = $group->first();
                $user  = $first->creator;

                return [
                    'user_name' => $user?->name ?? 'System',
                    'role_name' => $user?->roles?->first()?->name ?? ($first->driver_id ? 'Driver' : 'Staff'),
                    'invoices'  => $group->count(),
                    'billed'    => (float) $group->sum('total_amount'),
                    'paid'      => (float) $group->sum('paid_amount'),
                    'due'       => (float) $group->sum('due_amount'),
                ];
            })
            ->sortByDesc('billed')
            ->values();

        // 10. Aggregate Summary Metrics
        $grossSales       = (float) $allSales->sum('total_amount');
        $salesPaid        = (float) $allSales->sum('paid_amount');
        $salesDue         = (float) $allSales->sum('due_amount');
        $returnsTotal     = (float) $saleReturns->sum('total_return_amount');
        $cashBankRefunds  = (float) $saleReturns
            ->filter(fn (SaleReturn $ret) => in_array(strtolower((string) $ret->refund_method), ['cash', 'bank'], true))
            ->sum('total_return_amount');
        $udhaarRefunds    = (float) $saleReturns
            ->filter(fn (SaleReturn $ret) => strtolower((string) $ret->refund_method) === 'udhaar')
            ->sum('total_return_amount');

        $baqayaReceived   = (float) $payments->sum('amount');
        $expensesTotal    = (float) $expenses->sum('amount');
        $purchasesTotal   = (float) $purchases->sum('total_amount');
        $supplierPaid     = (float) $purchasePayments->sum('amount');

        $mainBilled       = (float) $mainSales->sum('total_amount');
        $mainPaid         = (float) $mainSales->sum('paid_amount');
        $mainDue          = (float) $mainSales->sum('due_amount');

        $driverBilled     = (float) $driverSales->sum('total_amount');
        $driverPaid       = (float) $driverSales->sum('paid_amount');
        $driverDue        = (float) $driverSales->sum('due_amount');

        $cashOutflow      = $expensesTotal + $supplierPaid + $cashBankRefunds;

        $summary = [
            'gross_sales'         => $grossSales,
            'net_sales'           => $grossSales - $returnsTotal,
            'total_invoices'      => $allSales->count(),
            'sales_paid'          => $salesPaid,
            'sales_due'           => $salesDue,
            'main_count'          => $mainSales->count(),
            'main_billed'         => $mainBilled,
            'main_paid'           => $mainPaid,
            'main_due'            => $mainDue,
            'driver_count'        => $driverSales->count(),
            'driver_billed'       => $driverBilled,
            'driver_paid'         => $driverPaid,
            'driver_due'          => $driverDue,
            'returns_count'       => $saleReturns->count(),
            'returns_total'       => $returnsTotal,
            'cash_bank_refunds'   => $cashBankRefunds,
            'udhaar_refunds'      => $udhaarRefunds,
            'baqaya_count'        => $payments->count(),
            'baqaya_received'     => $baqayaReceived,
            'purchases_count'     => $purchases->count(),
            'purchases_total'     => $purchasesTotal,
            'supplier_paid_count' => $purchasePayments->count(),
            'supplier_paid'       => $supplierPaid,
            'expenses_count'      => $expenses->count(),
            'expenses_total'      => $expensesTotal,
            'cash_outflow'        => $cashOutflow,
            'net_after_outflow'   => $salesPaid - $cashOutflow,
            'assignments_count'   => $stockAssignments->count(),
            'movements_count'     => $stockMovementsCount,
            'activity_count'      => $activityCount,
        ];

        $paymentMethodBreakdown = $payments
            ->groupBy(fn (Payment $p) => strtolower((string) ($p->payment_method ?: 'cash')))
            ->map(fn (Collection $group, string $method) => [
                'method' => ucfirst($method),
                'count'  => $group->count(),
                'amount' => (float) $group->sum('amount'),
            ])
            ->values();

        return [
            'date'                   => $day,
            'dateStr'                => $dateStr,
            'dateLabel'              => $day->format('d M Y (l)'),
            'summary'                => $summary,
            'allSales'               => $allSales,
            'mainSales'              => $mainSales,
            'driverSales'            => $driverSales,
            'driverSummary'          => $driverSummary,
            'staffBreakdown'         => $staffBreakdown,
            'saleReturns'            => $saleReturns,
            'payments'               => $payments,
            'paymentMethodBreakdown' => $paymentMethodBreakdown,
            'purchases'              => $purchases,
            'purchasePayments'       => $purchasePayments,
            'expenses'               => $expenses,
            'stockAssignments'       => $stockAssignments,
            'stockMovements'         => $stockMovements,
            'activityLogs'           => $activityLogs,
        ];
    }

    /**
     * Summarize sales, stock loads, and collections per driver for the selected day.
     */
    private function buildDriverSummary(
        Collection $driverSales,
        Collection $payments,
        Collection $stockAssignments,
        ?int $branchId,
        ?int $tenantId
    ): Collection {
        $auth = auth()->user();

        $driversQuery = User::role('Driver')->with(['vehicle.location']);
        if ($tenantId !== null) {
            $driversQuery->where('tenant_id', $tenantId);
        } elseif ($auth && !$auth->isSuperAdmin() && $auth->tenant_id !== null) {
            $driversQuery->where('tenant_id', $auth->tenant_id);
        }

        if ($branchId !== null) {
            $driversQuery->where('branch_id', $branchId);
        }

        $drivers = $driversQuery->orderBy('name')->get()->keyBy('id');

        // Ensure any driver present in sales or assignments is also represented
        $extraDriverIds = $driverSales->pluck('driver_id')
            ->merge($stockAssignments->map(fn (StockAssignment $a) => $a->vehicle?->driver_id))
            ->filter()
            ->unique()
            ->diff($drivers->keys());

        if ($extraDriverIds->isNotEmpty()) {
            User::with(['vehicle.location'])
                ->whereIn('id', $extraDriverIds)
                ->get()
                ->each(fn (User $d) => $drivers->put($d->id, $d));
        }

        return $drivers->map(function (User $driver) use ($driverSales, $payments, $stockAssignments) {
            $sales = $driverSales->filter(fn (Sale $s) => (int) $s->driver_id === (int) $driver->id);

            $driverPayments = $payments->filter(function (Payment $p) use ($driver) {
                if ($p->received_by_user_id !== null) {
                    return (int) $p->received_by_user_id === (int) $driver->id;
                }

                return (int) $p->created_by === (int) $driver->id;
            });

            $vehicleId   = $driver->vehicle?->id;
            $assignments = $vehicleId
                ? $stockAssignments->filter(fn (StockAssignment $a) => (int) $a->vehicle_id === (int) $vehicleId)
                : collect();

            $loadedQty   = 0.0;
            $returnedQty = 0.0;
            foreach ($assignments as $assignment) {
                $loadedQty   += (float) $assignment->items->sum('quantity');
                $returnedQty += (float) $assignment->items->sum('returned_quantity');
            }

            return [
                'driver'            => $driver,
                'vehicle'           => $driver->vehicle,
                'invoices'          => $sales->count(),
                'billed'            => (float) $sales->sum('total_amount'),
                'paid'              => (float) $sales->sum('paid_amount'),
                'due'               => (float) $sales->sum('due_amount'),
                'recoveries_count'  => $driverPayments->count(),
                'recoveries_amount' => (float) $driverPayments->sum('amount'),
                'assignments_count' => $assignments->count(),
                'loaded_qty'        => $loadedQty,
                'returned_qty'      => $returnedQty,
                'sales'             => $sales->values(),
            ];
        })->sortByDesc('billed')->values();
    }
}
