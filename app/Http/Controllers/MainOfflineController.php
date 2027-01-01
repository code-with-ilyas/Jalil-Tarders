<?php

namespace App\Http\Controllers;

use App\Mail\PurchasePaymentMail;
use App\Mail\SaleInvoiceMail;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Location;
use App\Models\OfflineSyncReview;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockAssignment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Vehicle;
use App\Models\Warehouse;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Services\MasterDataService;
use App\Services\PurchaseService;
use App\Services\SaleReturnService;
use App\Services\SaleService;
use App\Services\StockAssignmentService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Main-system Offline Phase 1 — sync backend.
 *
 * Driver offline PWA (DriverController) se alag hai; driver side untouched.
 * Main offline sirf tab chalta hai jab DONO ON hon:
 *   1. Super Admin global toggle: SiteSetting::isMainOfflineEnabled()
 *   2. Tenant ka 'offline' module: Tenant::offlineEnabled()
 * Warna bootstrap/sync dono 403 (JSON) dete hain.
 *
 * Endpoints (tenant auth + tenant.active + station.access ke andar):
 *   GET  /offline/bootstrap  — snapshot (products, stock, customers, ...)
 *   POST /offline/sync       — {ops:[{kind, client_ref, payload, client_created_at}]}
 */
class MainOfflineController extends Controller
{
    public const SNAPSHOT_VERSION = 4;

    public const EXPENSE_CATEGORIES = ['Rent', 'Utilities', 'Salary', 'Transport', 'Food', 'Maintenance', 'Marketing', 'Other'];

    public const PAYMENT_METHODS = [
        ['value' => 'cash', 'label' => 'Cash'],
        ['value' => 'bank', 'label' => 'Bank Transfer'],
        ['value' => 'easypaisa', 'label' => 'Easypaisa'],
        ['value' => 'jazzcash', 'label' => 'JazzCash'],
        ['value' => 'cheque', 'label' => 'Cheque'],
    ];

    public const EXPENSE_PAYMENT_METHODS = [
        ['value' => 'cash', 'label' => 'Cash'],
        ['value' => 'bank', 'label' => 'Bank Transfer'],
        ['value' => 'card', 'label' => 'Card'],
        ['value' => 'online', 'label' => 'Online'],
    ];

    // ==========================================
    // GET /offline/bootstrap
    // ==========================================
    public function bootstrap(Request $request)
    {
        $user = auth()->user();

        if ($block = $this->offlineBlock($user)) {
            return response()->json($block, 403);
        }

        // Phase 4: device register/update (snapshot ka waqt bhi note hota hai)
        app(\App\Services\OfflineSyncAuditService::class)->touchDevice(
            $user,
            $request->query('device_id'),
            $request->query('device_label'),
            \App\Models\OfflineDevice::SOURCE_MAIN,
            snapshot: true
        );

        return response()->json([
            'success' => true,
        ] + $this->buildBootstrapData($user));
    }

    // ==========================================
    // POST /offline/sync
    // ==========================================
    public function sync(Request $request)
    {
        $user = auth()->user();
        $syncStartedAt = now();

        if ($block = $this->offlineBlock($user)) {
            return response()->json($block, 403);
        }

        $ops = $request->input('ops', $request->input('operations'));

        if (!is_array($ops) || count($ops) === 0 || count($ops) > 200) {
            return response()->json([
                'success' => false,
                'message' => 'ops array zaroori hai (1 se 200 operations tak).',
            ], 422);
        }

        $results       = [];
        $tempIdMap     = [];
        $syncedCount   = 0;
        $reviewCount   = 0;
        $duplicateCount = 0;
        $errorCount    = 0;

        foreach (array_values($ops) as $index => $op) {
            $clientRef = is_array($op) ? trim((string) ($op['client_ref'] ?? '')) : '';
            $kind      = is_array($op) ? trim((string) ($op['kind'] ?? '')) : '';
            $payload   = is_array($op) && is_array($op['payload'] ?? null) ? $op['payload'] : [];

            $clientCreatedAt = null;
            if (is_array($op) && !empty($op['client_created_at'])) {
                try {
                    $clientCreatedAt = Carbon::parse((string) $op['client_created_at']);
                } catch (\Throwable) {
                    $clientCreatedAt = null;
                }
            }

            if ($clientRef === '' || mb_strlen($clientRef) > 100) {
                $results[] = [
                    'client_ref' => $clientRef !== '' ? $clientRef : 'op-' . $index,
                    'kind'       => $kind,
                    'status'     => 'error',
                    'message'    => 'client_ref zaroori hai (max 100 characters).',
                ];
                $errorCount++;
                continue;
            }

            try {
                $result = DB::transaction(function () use ($kind, $user, $clientRef, $payload, $clientCreatedAt, &$tempIdMap) {
                    return match ($kind) {
                        'customer'         => $this->syncCustomer($user, $clientRef, $payload, $tempIdMap),
                        'sale'             => $this->syncSale($user, $clientRef, $payload, $clientCreatedAt, $tempIdMap),
                        'payment'          => $this->syncPayment($user, $clientRef, $payload, $tempIdMap),
                        'expense'          => $this->syncExpense($user, $clientRef, $payload, $clientCreatedAt),
                        'supplier'         => $this->syncSupplier($user, $clientRef, $payload, $tempIdMap),
                        'purchase'         => $this->syncPurchase($user, $clientRef, $payload, $clientCreatedAt, $tempIdMap),
                        'purchase_payment' => $this->syncPurchasePayment($user, $clientRef, $payload, $clientCreatedAt),
                        'sale_return'      => $this->syncSaleReturn($user, $clientRef, $payload),
                        'stock_assignment' => $this->syncStockAssignment($user, $clientRef, $payload, $clientCreatedAt, $tempIdMap),
                        'stock_return'     => $this->syncStockReturn($user, $clientRef, $payload),
                        'stock_adjustment' => $this->syncStockAdjustment($user, $clientRef, $payload, $tempIdMap),
                        'product_create'   => $this->syncMasterCreate($user, $clientRef, 'product', $payload, $tempIdMap),
                        'product_update'   => $this->syncMasterUpdate($user, $clientRef, 'product', $payload, $tempIdMap),
                        'category_create'  => $this->syncMasterCreate($user, $clientRef, 'category', $payload, $tempIdMap),
                        'category_update'  => $this->syncMasterUpdate($user, $clientRef, 'category', $payload, $tempIdMap),
                        'unit_create'      => $this->syncMasterCreate($user, $clientRef, 'unit', $payload, $tempIdMap),
                        'unit_update'      => $this->syncMasterUpdate($user, $clientRef, 'unit', $payload, $tempIdMap),
                        'warehouse_create' => $this->syncMasterCreate($user, $clientRef, 'warehouse', $payload, $tempIdMap),
                        'warehouse_update' => $this->syncMasterUpdate($user, $clientRef, 'warehouse', $payload, $tempIdMap),
                        'location_create'  => $this->syncMasterCreate($user, $clientRef, 'location', $payload, $tempIdMap),
                        'location_update'  => $this->syncMasterUpdate($user, $clientRef, 'location', $payload, $tempIdMap),
                        'vehicle_create'   => $this->syncMasterCreate($user, $clientRef, 'vehicle', $payload, $tempIdMap),
                        'vehicle_update'   => $this->syncMasterUpdate($user, $clientRef, 'vehicle', $payload, $tempIdMap),
                        'user_create'      => $this->syncUserCreate($user, $clientRef, $payload, $tempIdMap),
                        default            => [
                            'client_ref' => $clientRef,
                            'kind'       => $kind,
                            'status'     => 'error',
                            'message'    => 'Unknown kind — allowed: sale, payment, customer, expense, supplier, purchase, purchase_payment, sale_return, stock_assignment, stock_return, stock_adjustment, product_create, product_update, category_create, category_update, unit_create, unit_update, warehouse_create, warehouse_update, location_create, location_update, vehicle_create, vehicle_update, user_create.',
                        ],
                    };
                });
            } catch (\Throwable $e) {
                Log::warning('Main offline sync op failed', [
                    'client_ref' => $clientRef,
                    'kind'       => $kind,
                    'error'      => $e->getMessage(),
                ]);
                $result = [
                    'client_ref' => $clientRef,
                    'kind'       => $kind,
                    'status'     => 'error',
                    'message'    => $e->getMessage(),
                ];
            }

            match ($result['status'] ?? 'error') {
                'synced'    => $syncedCount++,
                'review'    => $reviewCount++,
                'duplicate' => $duplicateCount++,
                default     => $errorCount++,
            };

            $results[] = $result;
        }

        // Phase 4: sync history/audit — har batch ka record
        app(\App\Services\OfflineSyncAuditService::class)->recordSync(
            $user,
            $request->input('device_id'),
            $request->input('device_label'),
            \App\Models\OfflineSyncLog::SOURCE_MAIN,
            count($ops),
            $syncedCount,
            $duplicateCount,
            $reviewCount,
            $errorCount,
            $syncStartedAt
        );

        return response()->json([
            'success'         => true,
            'synced_count'    => $syncedCount,
            'review_count'    => $reviewCount,
            'duplicate_count' => $duplicateCount,
            'error_count'     => $errorCount,
            'results'         => $results,
            'temp_id_map'     => (object) $tempIdMap,
            'bootstrap'       => $this->buildBootstrapData($user),
        ]);
    }

    // ==========================================
    // Guards / helpers
    // ==========================================

    /**
     * Offline band ho to 403 payload, warna null.
     * Dono shartein: Super Admin global toggle + tenant offline module.
     */
    private function offlineBlock(User $user): ?array
    {
        if (!SiteSetting::isMainOfflineEnabled()) {
            return [
                'success' => false,
                'reason'  => 'global_off',
                'message' => 'Main Offline Mode Super Admin ne OFF kiya hua hai.',
            ];
        }

        $tenant = $user->tenant;
        if (!$tenant || !$tenant->offlineEnabled()) {
            return [
                'success' => false,
                'reason'  => 'tenant_off',
                'message' => 'Offline Mode is account ke liye ON nahi hai.',
            ];
        }

        return null;
    }

    /** Layout ke $canPerm jaisa: Admin/Super Admin ko sab, warna permission check. */
    private function canDo(User $user, string|array $permissions): bool
    {
        if ($user->hasRole('Admin') || $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasAnyPermission((array) $permissions);
    }

    private function moduleOk(User $user, string $module): bool
    {
        $tenant = $user->tenant;
        if ($tenant && !$tenant->hasModule($module)) {
            return false;
        }

        $branch = $user->branch;
        if ($branch && !$branch->hasModule($module)) {
            return false;
        }

        return true;
    }

    /**
     * User ki accessible locations: tenant ki active locations.
     * Branch assign ho to us branch ki + bina-branch wali locations;
     * kuch na mile (purana data) to tenant ki saari active locations.
     */
    private function accessibleLocations(User $user)
    {
        $query = Location::where('is_active', true)->orderBy('name');

        if ($user->branch_id) {
            $branchId = (int) $user->branch_id;
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        }

        $locations = $query->get();

        if ($locations->isEmpty() && $user->branch_id) {
            $locations = Location::where('is_active', true)->orderBy('name')->get();
        }

        return $locations;
    }

    private function errorResult(string $clientRef, string $kind, string $message): array
    {
        return [
            'client_ref' => $clientRef,
            'kind'       => $kind,
            'status'     => 'error',
            'message'    => $message,
        ];
    }

    /**
     * Sale/payment payload se customer resolve karein.
     * Returns [?int $customerId, ?string $errorMessage, bool $provided]
     * $provided=false matlab customer diya hi nahi gaya (sale par walk-in chalega).
     */
    private function resolveCustomerId(User $user, array $payload, array $tempIdMap): array
    {
        $rawId = $payload['customer_id'] ?? null;

        if (is_numeric($rawId) && (int) $rawId > 0) {
            $customer = Customer::find((int) $rawId); // tenant scope: dusre tenant ka customer nahi milega
            if (!$customer) {
                return [null, 'Customer nahi mila — dusre account ka customer sync nahi ho sakta.', true];
            }
            return [$customer->id, null, true];
        }

        $tempId = '';
        if (is_string($rawId) && trim($rawId) !== '') {
            $tempId = trim($rawId);
        } elseif (!empty($payload['temp_customer_id'])) {
            $tempId = trim((string) $payload['temp_customer_id']);
        }

        if ($tempId !== '') {
            if (isset($tempIdMap[$tempId])) {
                return [(int) $tempIdMap[$tempId], null, true];
            }
            return [null, 'Temp customer nahi mila — customer wali op sale/payment se pehle bhejein.', true];
        }

        return [null, null, false];
    }

    // ==========================================
    // Bootstrap snapshot
    // ==========================================
    private function buildBootstrapData(User $user): array
    {
        $tenant = $user->tenant;

        $canSales    = $this->canDo($user, 'view sales') && $this->moduleOk($user, 'pos');
        $canBaqaya   = $this->canDo($user, ['view baqaya', 'view customers', 'view shops']) && $this->moduleOk($user, 'baqaya');
        $canExpenses = $this->canDo($user, 'view expenses') && $this->moduleOk($user, 'expenses');
        // Phase 2
        $canPurchases  = $this->canDo($user, 'view purchases') && $this->moduleOk($user, 'purchases');
        $canReturns    = $this->canDo($user, 'view sale returns') && $this->moduleOk($user, 'returns');
        $canInventory  = $this->canDo($user, 'view stock') && $this->moduleOk($user, 'inventory');
        $canAssignments = $this->canDo($user, 'view assign-stock') && $this->moduleOk($user, 'fleet');
        $needsCatalog  = $canSales || $canInventory || $canAssignments || $canReturns;
        // Phase 3
        $canProducts   = $this->canDo($user, 'view products') && $this->moduleOk($user, 'inventory');
        $canWarehouses = $this->canDo($user, 'view warehouses') && $this->moduleOk($user, 'inventory');
        $canVehicles   = $this->canDo($user, 'view vehicles') && $this->moduleOk($user, 'fleet');
        $canUsers      = $this->canDo($user, 'view users') && $this->moduleOk($user, 'users');
        $canDashboard  = $this->canDo($user, 'view dashboard');
        $canReports    = $this->canDo($user, 'view reports') && $this->moduleOk($user, 'reports');

        $locations = collect();
        $products  = collect();
        $stock     = collect();

        if ($needsCatalog || $canWarehouses) {
            $locations = $this->accessibleLocations($user);
            $locationIds = $locations->pluck('id')->all();

            $products = Product::where('is_active', true)
                ->with('prices')
                ->orderBy('name')
                ->get()
                ->map(fn ($p) => [
                    'id'              => $p->id,
                    'name'            => $p->name,
                    'sku'             => $p->sku,
                    'unit'            => $p->displayUnit(),
                    'wholesale_unit'  => $p->displayWholesaleUnit(),
                    'unit_size'       => $p->unit_size !== null ? (float) $p->unit_size : null,
                    'category'        => $p->category,
                    'retail_price'    => (float) $p->retailPrice(),
                    'wholesale_price' => (float) $p->wholesalePrice(),
                    'updated_at'      => $p->updated_at?->toIso8601String(),
                    // cost_price kabhi snapshot mein nahi jata
                ])->values();

            $stock = Stock::whereIn('location_id', $locationIds)
                ->get()
                ->map(fn ($s) => [
                    'product_id'        => (int) $s->product_id,
                    'location_id'       => (int) $s->location_id,
                    'quantity'          => (float) $s->quantity,
                    'reserved_quantity' => (float) $s->reserved_quantity,
                    'available_quantity' => max(0.0, round((float) $s->quantity - (float) $s->reserved_quantity, 2)),
                ])->values();
        }

        $customers = collect();
        if ($canBaqaya) {
            $customers = Customer::where('is_active', true)
                ->withSum('sales', 'due_amount')
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'email', 'type', 'address', 'area'])
                ->map(fn ($c) => [
                    'id'      => $c->id,
                    'name'    => $c->name,
                    'phone'   => $c->phone ?? '',
                    'email'   => $c->email ?? '',
                    'type'    => $c->type ?? 'retail',
                    'address' => $c->address ?? '',
                    'area'    => $c->area ?? '',
                    'due'     => max(0.0, round((float) ($c->sales_sum_due_amount ?? 0), 2)),
                ])->values();
        }

        $expenseCategories = self::EXPENSE_CATEGORIES;
        if ($canExpenses) {
            $existing = Expense::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->pluck('category')
                ->all();
            foreach ($existing as $cat) {
                if (!in_array($cat, $expenseCategories, true)) {
                    $expenseCategories[] = $cat;
                }
            }
        }

        // ── Phase 2 snapshot: suppliers, purchases, recent sales, fleet ──
        $suppliers    = collect();
        $purchases    = collect();
        $recentSales  = collect();
        $vehicles     = collect();
        $assignments  = collect();

        if ($canPurchases) {
            $suppliers = Supplier::where('is_active', true)
                ->withSum('purchases', 'due_amount')
                ->orderBy('name')
                ->get(['id', 'name', 'company_name', 'phone', 'email'])
                ->map(fn ($sup) => [
                    'id'           => $sup->id,
                    'name'         => $sup->name,
                    'company_name' => $sup->company_name ?? '',
                    'phone'        => $sup->phone ?? '',
                    'email'        => $sup->email ?? '',
                    'due'          => max(0.0, round((float) ($sup->purchases_sum_due_amount ?? 0), 2)),
                ])->values();

            // Supplier payments ke liye recent purchases (60 din / 100 tak)
            $purchases = Purchase::with('supplier:id,name')
                ->where('purchase_date', '>=', now()->subDays(60)->toDateString())
                ->latest('purchase_date')
                ->limit(100)
                ->get()
                ->map(fn ($p) => [
                    'id'            => $p->id,
                    'purchase_no'   => $p->purchase_no,
                    'supplier_id'   => $p->supplier_id,
                    'supplier_name' => $p->supplier?->name ?? '',
                    'purchase_date' => $p->purchase_date?->toDateString(),
                    'total'         => (float) $p->total_amount,
                    'paid'          => (float) $p->paid_amount,
                    'due'           => (float) $p->due_amount,
                    'items_summary' => $p->items_summary ?? '',
                ])->values();
        }

        if ($canReturns) {
            // Sale returns ke liye recent sales (60 din / 200 tak) —
            // sirf wohi jinki koi item abhi returnable ho
            $sales = Sale::with(['items.product', 'customer:id,name'])
                ->where('created_at', '>=', now()->subDays(60))
                ->latest()
                ->limit(200)
                ->get();

            $returnedByItem = SaleReturnItem::whereIn('sale_item_id', $sales->flatMap(fn ($s) => $s->items->pluck('id')))
                ->selectRaw('sale_item_id, SUM(quantity) as qty')
                ->groupBy('sale_item_id')
                ->pluck('qty', 'sale_item_id');

            $recentSales = $sales->map(function ($sale) use ($returnedByItem) {
                $items = $sale->items->map(function ($i) use ($returnedByItem) {
                    $returned = (float) ($returnedByItem[$i->id] ?? 0);
                    return [
                        'sale_item_id'   => $i->id,
                        'product_id'     => $i->product_id,
                        'product_name'   => $i->product?->name ?? ('Product #' . $i->product_id),
                        'quantity'       => (float) $i->quantity,
                        'unit_price'     => (float) $i->unit_price,
                        'returned_qty'   => $returned,
                        'returnable_qty' => max(0.0, round((float) $i->quantity - $returned, 2)),
                    ];
                })->values();

                return [
                    'id'            => $sale->id,
                    'invoice_no'    => $sale->invoice_no,
                    'customer_id'   => $sale->customer_id,
                    'customer_name' => $sale->customer?->name ?? 'Walk-in Customer',
                    'location_id'   => $sale->location_id,
                    'sale_date'     => $sale->created_at?->toDateString(),
                    'total'         => (float) $sale->total_amount,
                    'paid'          => (float) $sale->paid_amount,
                    'due'           => (float) $sale->due_amount,
                    'items'         => $items,
                ];
            })->filter(fn ($s) => collect($s['items'])->sum('returnable_qty') > 0)->values();
        }

        if ($canAssignments || $canVehicles) {
            $vehicles = Vehicle::with(['location:id,name', 'driver:id,name'])
                ->orderBy('plate_number')
                ->get()
                ->map(fn ($v) => [
                    'id'            => $v->id,
                    'name'          => $v->name ?? '',
                    'plate_number'  => $v->plate_number,
                    'location_id'   => $v->location_id,
                    'location_name' => $v->location?->name ?? '',
                    'driver_id'     => $v->driver_id,
                    'driver_name'   => $v->driver?->name ?? ($v->driver_name ?? ''),
                    'driver_phone'  => $v->driver_phone ?? '',
                    'is_active'     => (bool) $v->is_active,
                    'updated_at'    => $v->updated_at?->toIso8601String(),
                ])->values();
        }

        if ($canAssignments) {

            // Stock returns ke liye open assignments (100 tak)
            $openAssignments = StockAssignment::with(['items.product', 'vehicle:id,plate_number', 'fromLocation:id,name'])
                ->whereIn('status', ['completed', 'partial_returned'])
                ->latest()
                ->limit(100)
                ->get();

            $vehicleStock = Stock::whereIn('location_id', $openAssignments->pluck('to_location_id')->unique())
                ->get()
                ->groupBy(fn ($st) => $st->location_id . ':' . $st->product_id);

            $assignments = $openAssignments->map(function ($a) use ($vehicleStock) {
                return [
                    'id'               => $a->id,
                    'assignment_no'    => $a->assignment_no,
                    'from_location_id' => $a->from_location_id,
                    'from_name'        => $a->fromLocation?->name ?? '',
                    'to_location_id'   => $a->to_location_id,
                    'vehicle_id'       => $a->vehicle_id,
                    'vehicle_plate'    => $a->vehicle?->plate_number ?? '',
                    'status'           => $a->status,
                    'assignment_date'  => $a->assignment_date?->toDateString(),
                    'items'            => $a->items->map(function ($i) use ($a, $vehicleStock) {
                        $onVehicle = (float) ($vehicleStock[$a->to_location_id . ':' . $i->product_id][0]->quantity ?? 0);
                        $remaining = max(0.0, (float) $i->remainingQuantity());
                        return [
                            'assignment_item_id' => $i->id,
                            'product_id'         => $i->product_id,
                            'product_name'       => $i->product?->name ?? ('Product #' . $i->product_id),
                            'quantity'           => (float) $i->quantity,
                            'returned_quantity'  => (float) ($i->returned_quantity ?? 0),
                            'remaining'          => round($remaining, 2),
                            'on_vehicle'         => round($onVehicle, 2),
                            'returnable'         => round(min($onVehicle, $remaining), 2),
                        ];
                    })->values(),
                ];
            })->values();
        }

        // ── Phase 3 snapshot: master data + dashboard + reports ──
        $categories = collect();
        $units      = collect();
        $warehouses = collect();
        $roles      = collect();
        $drivers    = collect();
        $dashboard  = null;
        $reports    = null;

        if ($canProducts) {
            $categories = Category::orderBy('name')
                ->get()
                ->map(fn ($c) => [
                    'id'          => $c->id,
                    'name'        => $c->name,
                    'slug'        => $c->slug,
                    'description' => $c->description ?? '',
                    'is_active'   => (bool) $c->is_active,
                    'updated_at'  => $c->updated_at?->toIso8601String(),
                ])->values();

            $units = Unit::orderBy('name')
                ->get()
                ->map(fn ($u) => [
                    'id'         => $u->id,
                    'name'       => $u->name,
                    'code'       => $u->code,
                    'applies_to' => $u->applies_to,
                    'is_active'  => (bool) $u->is_active,
                    'updated_at' => $u->updated_at?->toIso8601String(),
                ])->values();
        }

        if ($canWarehouses) {
            $warehouses = Warehouse::with('location:id,name,warehouse_id')
                ->orderBy('name')
                ->get()
                ->map(fn ($w) => [
                    'id'          => $w->id,
                    'name'        => $w->name,
                    'address'     => $w->address ?? '',
                    'phone'       => $w->phone ?? '',
                    'is_active'   => (bool) $w->is_active,
                    'location_id' => $w->location?->id,
                    'updated_at'  => $w->updated_at?->toIso8601String(),
                ])->values();
        }

        if ($canUsers) {
            $roles = \Spatie\Permission\Models\Role::where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $user->tenant_id))
                ->where('name', '!=', 'Super Admin')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])
                ->values();
        }

        if ($canVehicles || $canUsers) {
            $drivers = User::role('Driver')
                ->where('tenant_id', $user->tenant_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone'])
                ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'phone' => $d->phone ?? ''])
                ->values();
        }

        if ($canDashboard) {
            $dashboard = $this->buildDashboardSnapshot($user);
        }

        if ($canReports) {
            $reports = $this->buildReportsSnapshot($user);
        }

        return [
            'snapshot_version' => self::SNAPSHOT_VERSION,
            'server_time'      => now()->toIso8601String(),
            'csrf_token'       => csrf_token(),
            'offline'          => [
                'global_enabled' => true,
                'tenant_enabled' => true,
            ],
            'tenant' => $tenant ? [
                'id'   => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ] : null,
            'user' => [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'tenant_id'   => $user->tenant_id,
                'branch_id'   => $user->branch_id,
                // Phase 4: device PIN verifier (PIN set ho tabhi; plaintext kabhi nahi)
                'pin'         => $user->offlinePinVerifier(),
                'roles'       => $user->getRoleNames()->values()->all(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'can'         => [
                    'create_sale'     => $canSales,
                    'receive_payment' => $this->canDo($user, 'view baqaya') && $this->moduleOk($user, 'baqaya'),
                    'create_customer' => $canBaqaya,
                    'create_expense'  => $canExpenses,
                    'view_stock'      => $canInventory,
                    'resolve_reviews' => $this->canDo($user, 'view stock'),
                    'create_purchase'    => $canPurchases,
                    'create_supplier'    => $canPurchases,
                    'purchase_payment'   => $canPurchases,
                    'create_sale_return' => $canReturns,
                    'create_assignment'  => $canAssignments,
                    'stock_return'       => $canAssignments,
                    'stock_adjustment'   => $canInventory,
                    'manage_products'    => $canProducts,
                    'manage_warehouses'  => $canWarehouses,
                    'manage_vehicles'    => $canVehicles,
                    'manage_users'       => $canUsers,
                    'view_dashboard'     => $canDashboard,
                    'view_reports'       => $canReports,
                ],
            ],
            'locations' => $locations->map(fn ($l) => [
                'id'           => $l->id,
                'name'         => $l->name,
                'type'         => $l->type,
                'branch_id'    => $l->branch_id,
                'warehouse_id' => $l->warehouse_id,
                'is_active'    => (bool) $l->is_active,
                'updated_at'   => $l->updated_at?->toIso8601String(),
            ])->values(),
            'products'  => $products,
            'stock'     => $stock,
            'customers' => $customers,
            'categories' => $categories,
            'units'      => $units,
            'warehouses' => $warehouses,
            'roles'      => $roles,
            'drivers'    => $drivers,
            'dashboard'  => $dashboard,
            'reports'    => $reports,
            'suppliers'    => $suppliers,
            'purchases'    => $purchases,
            'recent_sales' => $recentSales,
            'vehicles'     => $vehicles,
            'assignments'  => $assignments,
            'purchase_payment_methods' => $canPurchases ? [
                ['value' => 'cash', 'label' => 'Cash'],
                ['value' => 'bank', 'label' => 'Bank Transfer'],
                ['value' => 'cheque', 'label' => 'Cheque'],
                ['value' => 'online', 'label' => 'Online'],
            ] : [],
            'expense_categories'       => $canExpenses ? $expenseCategories : [],
            'expense_payment_methods'  => $canExpenses ? self::EXPENSE_PAYMENT_METHODS : [],
            'payment_methods'          => self::PAYMENT_METHODS,
        ];
    }

    // ==========================================
    // Phase 3: Dashboard + Reports snapshot
    // ==========================================

    /** DashboardController wale hi formulas (today cash, low stock threshold 10). */
    private function buildDashboardSnapshot(User $user): array
    {
        $today = today();
        $monthStart = now()->startOfMonth();

        $salesToday = Sale::whereDate('created_at', $today);
        $todayCash = (float) (clone $salesToday)
            ->selectRaw('COALESCE(SUM(CASE WHEN paid_amount > total_amount THEN total_amount ELSE paid_amount END), 0) as v')
            ->value('v');

        $lowStockThreshold = 10;
        $lowStockItems = Stock::with(['product:id,name', 'location:id,name'])
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $lowStockThreshold)
            ->orderBy('quantity')
            ->take(10)
            ->get()
            ->map(fn ($s) => [
                'product_id'    => $s->product_id,
                'product_name'  => $s->product?->name ?? ('Product #' . $s->product_id),
                'location_name' => $s->location?->name ?? '',
                'quantity'      => (float) $s->quantity,
            ])->values();

        return [
            'today_sales_total'   => round((float) (clone $salesToday)->sum('total_amount'), 2),
            'today_sales_count'   => (clone $salesToday)->count(),
            'today_cash'          => round($todayCash, 2),
            'today_due'           => round((float) (clone $salesToday)->where('due_amount', '>', 0)->sum('due_amount'), 2),
            'month_sales_total'   => round((float) Sale::where('created_at', '>=', $monthStart)->sum('total_amount'), 2),
            'month_sales_count'   => Sale::where('created_at', '>=', $monthStart)->count(),
            'total_receivable'    => round((float) Sale::where('due_amount', '>', 0)->sum('due_amount'), 2),
            'today_expenses_total' => round((float) Expense::whereDate('expense_date', $today)->sum('amount'), 2),
            'today_expenses_count' => Expense::whereDate('expense_date', $today)->count(),
            'total_stock_qty'     => round((float) Stock::where('quantity', '>', 0)->sum('quantity'), 2),
            'low_stock_count'     => Stock::where('quantity', '>', 0)->where('quantity', '<=', $lowStockThreshold)->count(),
            'out_of_stock_count'  => Stock::where('quantity', '<=', 0)->count(),
            'low_stock_items'     => $lowStockItems,
            'pending_reviews_count' => OfflineSyncReview::pending()->count(),
        ];
    }

    /** Offline estimate reports ka data (30 din window, caps ke sath). */
    private function buildReportsSnapshot(User $user): array
    {
        $from = now()->subDays(29)->startOfDay();

        // Daily sales — SQLite/MySQL dono par chale is liye PHP mein group karein
        $daily = Sale::where('created_at', '>=', $from)
            ->get(['created_at', 'total_amount', 'paid_amount', 'due_amount'])
            ->groupBy(fn ($s) => $s->created_at->toDateString())
            ->map(fn ($rows, $date) => [
                'date'  => $date,
                'total' => round((float) $rows->sum('total_amount'), 2),
                'count' => $rows->count(),
                'cash'  => round((float) $rows->sum(fn ($s) => min((float) $s->paid_amount, (float) $s->total_amount)), 2),
                'due'   => round((float) $rows->sum('due_amount'), 2),
            ])
            ->sortBy('date')
            ->values();

        $productSales = SaleItem::whereHas('sale', fn ($q) => $q->where('created_at', '>=', $from))
            ->with('product:id,name')
            ->get()
            ->groupBy('product_id')
            ->map(fn ($rows) => [
                'product_id'   => (int) $rows->first()->product_id,
                'product_name' => $rows->first()->product?->name ?? ('Product #' . $rows->first()->product_id),
                'quantity'     => round((float) $rows->sum('quantity'), 2),
                'amount'       => round((float) $rows->sum('total'), 2),
            ])
            ->sortByDesc('amount')
            ->take(20)
            ->values();

        $locationIds = $this->accessibleLocations($user)->pluck('id')->all();
        $stockSummary = Stock::with(['product:id,name', 'location:id,name'])
            ->whereIn('location_id', $locationIds)
            ->orderBy('product_id')
            ->limit(500)
            ->get()
            ->map(fn ($s) => [
                'product_id'    => (int) $s->product_id,
                'product_name'  => $s->product?->name ?? ('Product #' . $s->product_id),
                'location_id'   => (int) $s->location_id,
                'location_name' => $s->location?->name ?? '',
                'quantity'      => (float) $s->quantity,
                'reserved_quantity' => (float) $s->reserved_quantity,
            ])->values();

        $baqayaList = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->get(['id', 'name', 'phone'])
            ->map(fn ($c) => [
                'customer_id' => $c->id,
                'name'        => $c->name,
                'phone'       => $c->phone ?? '',
                'due'         => round((float) ($c->sales_sum_due_amount ?? 0), 2),
            ])
            ->filter(fn ($c) => $c['due'] > 0)
            ->sortByDesc('due')
            ->take(200)
            ->values();

        $expensesByCategory = Expense::where('expense_date', '>=', $from->toDateString())
            ->get(['category', 'amount'])
            ->groupBy('category')
            ->map(fn ($rows, $cat) => [
                'category' => $cat ?: 'Other',
                'total'    => round((float) $rows->sum('amount'), 2),
                'count'    => $rows->count(),
            ])
            ->sortByDesc('total')
            ->values();

        return [
            'window_days'          => 30,
            'daily_sales'          => $daily,
            'product_sales'        => $productSales,
            'stock_summary'        => $stockSummary,
            'baqaya_list'          => $baqayaList,
            'expenses_by_category' => $expensesByCategory,
        ];
    }

    // ==========================================
    // Op: customer
    // ==========================================
    private function syncCustomer(User $user, string $clientRef, array $payload, array &$tempIdMap): array
    {
        if (!$this->canDo($user, ['view customers', 'view shops', 'view baqaya']) || !$this->moduleOk($user, 'baqaya')) {
            return $this->errorResult($clientRef, 'customer', 'Permission denied: customer banane ki ijazat nahi hai.');
        }

        $name  = trim((string) ($payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? '')) ?: null;
        $email = trim((string) ($payload['email'] ?? '')) ?: null;
        $type  = in_array($payload['type'] ?? '', ['retail', 'wholesale', 'shop'], true) ? $payload['type'] : 'retail';
        $tempId = trim((string) ($payload['temp_id'] ?? $payload['temp_customer_id'] ?? ''));

        if ($name === '') {
            return $this->errorResult($clientRef, 'customer', 'Customer ka naam zaroori hai.');
        }
        if ($phone !== null && mb_strlen($phone) > 30) {
            return $this->errorResult($clientRef, 'customer', 'Customer phone number bohat lamba hai.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->errorResult($clientRef, 'customer', 'Customer email ghalat hai.');
        }

        // Dedupe: (tenant, phone) — phone match ho to purana customer hi istemal hoga
        if ($phone !== null) {
            $existing = Customer::where('phone', $phone)->first();
            if ($existing) {
                if ($tempId !== '') {
                    $tempIdMap[$tempId] = $existing->id;
                }
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'customer',
                    'status'     => 'duplicate',
                    'temp_id'    => $tempId !== '' ? $tempId : null,
                    'server_id'  => $existing->id,
                    'message'    => 'Customer phone se pehle mojood hai — wahi customer istemal hoga.',
                    'customer'   => ['id' => $existing->id, 'name' => $existing->name, 'phone' => $existing->phone ?? ''],
                ];
            }
        }

        if ($email !== null) {
            $emailTaken = Customer::where('email', $email)->exists();
            if ($emailTaken) {
                return $this->errorResult($clientRef, 'customer', 'Yeh email pehle se kisi customer ke paas hai.');
            }
        }

        $customer = Customer::create([
            'name'      => $name,
            'phone'     => $phone,
            'email'     => $email,
            'type'      => $type,
            'address'   => isset($payload['address']) ? trim((string) $payload['address']) : null,
            'area'      => isset($payload['area']) ? trim((string) $payload['area']) : null,
            'is_active' => true,
        ]);

        if ($tempId !== '') {
            $tempIdMap[$tempId] = $customer->id;
        }

        return [
            'client_ref' => $clientRef,
            'kind'       => 'customer',
            'status'     => 'synced',
            'temp_id'    => $tempId !== '' ? $tempId : null,
            'server_id'  => $customer->id,
            'customer'   => ['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone ?? ''],
        ];
    }

    // ==========================================
    // Op: sale
    // ==========================================
    private function syncSale(User $user, string $clientRef, array $payload, ?Carbon $clientCreatedAt, array $tempIdMap): array
    {
        if (!$this->canDo($user, 'view sales') || !$this->moduleOk($user, 'pos')) {
            return $this->errorResult($clientRef, 'sale', 'Permission denied: sale banane ki ijazat nahi hai.');
        }

        // Dedupe: (tenant_id, client_ref)
        $existing = Sale::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'sale',
                'status'     => 'duplicate',
                'server_id'  => $existing->id,
                'invoice_no' => $existing->invoice_no,
                'message'    => 'Sale pehle sync ho chuki hai.',
            ];
        }

        // Location (tenant-scoped + accessible; temp location bhi chalegi)
        [$locationId, $locationError] = app(MasterDataService::class)
            ->resolveFk($payload['location_id'] ?? null, Location::class, $tempIdMap, 'Location');
        if ($locationError || !$locationId) {
            return $this->errorResult($clientRef, 'sale', $locationError ?? 'Location zaroori hai.');
        }
        $location = Location::find($locationId);
        if (!$location || !$location->is_active) {
            return $this->errorResult($clientRef, 'sale', 'Location nahi mili — dusre account ki location sync nahi ho sakti.');
        }
        $accessibleIds = $this->accessibleLocations($user)->pluck('id')->all();
        if (!in_array($location->id, $accessibleIds, true)) {
            return $this->errorResult($clientRef, 'sale', 'Yeh location is user ke liye accessible nahi hai.');
        }

        // Items
        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return $this->errorResult($clientRef, 'sale', 'Sale mein kam az kam aik item zaroori hai.');
        }

        $items = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                return $this->errorResult($clientRef, 'sale', 'Item ka product ghalat hai.');
            }
            // Product: real id ya isi batch mein bana temp product
            [$productId, $productError] = app(MasterDataService::class)
                ->resolveFk($raw['product_id'] ?? null, Product::class, $tempIdMap, 'Product');
            if ($productError || !$productId) {
                return $this->errorResult($clientRef, 'sale', $productError ?? 'Item ka product ghalat hai.');
            }
            $product = Product::find($productId); // tenant scope
            if (!$product) {
                return $this->errorResult($clientRef, 'sale', 'Product nahi mila — dusre account ka product sync nahi ho sakta.');
            }
            $qty   = $raw['quantity'] ?? null;
            $price = $raw['unit_price'] ?? null;
            if (!is_numeric($qty) || (float) $qty < 0.01) {
                return $this->errorResult($clientRef, 'sale', 'Item quantity ghalat hai (' . $product->name . ').');
            }
            if (!is_numeric($price) || (float) $price < 0) {
                return $this->errorResult($clientRef, 'sale', 'Item price ghalat hai (' . $product->name . ').');
            }
            $items[] = [
                'product_id' => $product->id,
                'quantity'   => (float) $qty,
                'unit_price' => (float) $price,
            ];
        }

        // Customer
        [$customerId, $customerError, $customerProvided] = $this->resolveCustomerId($user, $payload, $tempIdMap);
        if ($customerError) {
            return $this->errorResult($clientRef, 'sale', $customerError);
        }

        $customerPhone = isset($payload['customer_phone']) ? trim((string) $payload['customer_phone']) : null;
        $customerEmail = isset($payload['customer_email']) ? trim((string) $payload['customer_email']) : null;
        if ($customerPhone !== null && mb_strlen($customerPhone) > 30) {
            return $this->errorResult($clientRef, 'sale', 'Customer phone number bohat lamba hai.');
        }
        if ($customerEmail !== null && $customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->errorResult($clientRef, 'sale', 'Customer email ghalat hai.');
        }

        $type = in_array($payload['type'] ?? '', ['retail', 'wholesale'], true) ? $payload['type'] : 'retail';

        $paidAmount = $payload['paid_amount'] ?? 0;
        if (!is_numeric($paidAmount) || (float) $paidAmount < 0) {
            return $this->errorResult($clientRef, 'sale', 'Paid amount ghalat hai.');
        }
        $discount = $payload['discount'] ?? 0;
        if (!is_numeric($discount) || (float) $discount < 0) {
            return $this->errorResult($clientRef, 'sale', 'Discount ghalat hai.');
        }
        $notes = isset($payload['notes']) ? trim((string) $payload['notes']) : null;
        if ($notes !== null && mb_strlen($notes) > 500) {
            return $this->errorResult($clientRef, 'sale', 'Notes bohat lambe hain (max 500).');
        }

        // Offline bill ki tareekh (future ho to aaj par clamp)
        $saleDate = null;
        $dateSource = $clientCreatedAt;
        if (!$dateSource && !empty($payload['sale_date'])) {
            try {
                $dateSource = Carbon::parse((string) $payload['sale_date']);
            } catch (\Throwable) {
                $dateSource = null;
            }
        }
        if ($dateSource) {
            $saleDate = $dateSource->isFuture() ? today()->toDateString() : $dateSource->toDateString();
        }

        try {
            $result = app(SaleService::class)->createSale([
                'customer_id'    => $customerProvided ? $customerId : null,
                'customer_phone' => $customerPhone ?: null,
                'customer_email' => $customerEmail ?: null,
                'location_id'    => $location->id,
                'type'           => $type,
                'paid_amount'    => (float) $paidAmount,
                'discount'       => (float) $discount,
                'notes'          => $notes,
                'items'          => $items,
            ], $user, [
                'floor_stock' => true,
                'client_ref'  => $clientRef,
                'sale_date'   => $saleDate,
            ]);
        } catch (QueryException $e) {
            // Unique (tenant_id, client_ref) race — duplicate samjhein
            $dup = Sale::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'sale',
                    'status'     => 'duplicate',
                    'server_id'  => $dup->id,
                    'invoice_no' => $dup->invoice_no,
                    'message'    => 'Sale pehle sync ho chuki hai.',
                ];
            }
            throw $e;
        }

        $sale       = $result['sale'];
        $shortfalls = $result['shortfalls'];

        // Shortfall → Admin Review rows (usi transaction mein — caller ne wrap kiya hai)
        $shortfallDetails = [];
        foreach ($shortfalls as $sf) {
            OfflineSyncReview::create([
                'type'          => OfflineSyncReview::TYPE_STOCK_SHORT,
                'sale_id'       => $sale->id,
                'product_id'    => $sf['product_id'],
                'location_id'   => $sf['location_id'],
                'requested_qty' => $sf['requested_qty'],
                'available_qty' => $sf['available_qty'],
                'shortfall_qty' => $sf['shortfall_qty'],
                'status'        => OfflineSyncReview::STATUS_PENDING,
            ]);

            $shortfallDetails[] = [
                'product_id'    => $sf['product_id'],
                'product_name'  => Product::find($sf['product_id'])?->name ?? '',
                'requested_qty' => $sf['requested_qty'],
                'available_qty' => $sf['available_qty'],
                'shortfall_qty' => $sf['shortfall_qty'],
            ];
        }

        // Invoice email (online POS jaisa, best-effort) — transaction commit ke baad
        DB::afterCommit(fn () => $this->sendInvoiceEmail($sale->fresh()));

        $hasShortfall = count($shortfalls) > 0;

        return [
            'client_ref'   => $clientRef,
            'kind'         => 'sale',
            'status'       => $hasShortfall ? 'review' : 'synced',
            'server_id'    => $sale->id,
            'invoice_no'   => $sale->invoice_no,
            'total_amount' => (float) $sale->total_amount,
            'paid_amount'  => (float) $sale->paid_amount,
            'due_amount'   => (float) $sale->due_amount,
            'shortfalls'   => $shortfallDetails,
            'message'      => $hasShortfall
                ? 'Sale sync ho gayi lekin stock kam tha — kami Admin Review mein bhej di gayi hai.'
                : 'Sale sync ho gayi.',
        ];
    }

    // ==========================================
    // Op: payment
    // ==========================================
    private function syncPayment(User $user, string $clientRef, array $payload, array $tempIdMap): array
    {
        if (!$this->canDo($user, 'view baqaya') || !$this->moduleOk($user, 'baqaya')) {
            return $this->errorResult($clientRef, 'payment', 'Permission denied: payment lene ki ijazat nahi hai.');
        }

        // Dedupe: reference_no = client_ref (driver pattern)
        $existing = Payment::where('tenant_id', $user->tenant_id)
            ->where('reference_no', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'payment',
                'status'     => 'duplicate',
                'server_id'  => $existing->id,
                'message'    => 'Payment pehle sync ho chuki hai.',
            ];
        }

        [$customerId, $customerError, $customerProvided] = $this->resolveCustomerId($user, $payload, $tempIdMap);
        if ($customerError) {
            return $this->errorResult($clientRef, 'payment', $customerError);
        }
        if (!$customerProvided || !$customerId) {
            return $this->errorResult($clientRef, 'payment', 'Payment ke liye customer zaroori hai.');
        }

        $customer = Customer::find($customerId);
        if (!$customer) {
            return $this->errorResult($clientRef, 'payment', 'Customer nahi mila.');
        }

        $amount = $payload['amount'] ?? null;
        if (!is_numeric($amount) || (float) $amount < 0.01) {
            return $this->errorResult($clientRef, 'payment', 'Payment amount ghalat hai.');
        }

        $method = trim((string) ($payload['payment_method'] ?? 'cash'));
        if (!in_array($method, array_column(self::PAYMENT_METHODS, 'value'), true)) {
            $method = 'cash';
        }

        $receivedByUserId = $user->id;
        $receivedByName   = null;
        if (is_numeric($payload['received_by_user_id'] ?? null)) {
            $receiver = User::where('tenant_id', $user->tenant_id)
                ->find((int) $payload['received_by_user_id']);
            if ($receiver) {
                $receivedByUserId = $receiver->id;
            }
        } elseif (!empty($payload['received_by_name'])) {
            $receivedByUserId = null;
            $receivedByName   = mb_substr(trim((string) $payload['received_by_name']), 0, 100);
        }

        $notes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
            ? mb_substr(trim((string) $payload['notes']), 0, 500)
            : 'Offline Main Collection';

        // Ledger recalculation: paid_at_sale pehle derive karein (PaymentController::update
        // wala pattern), phir payment bana kar recalculate karein taake counter payments
        // ki derivation kharab na ho.
        $ledger      = app(CustomerLedgerService::class);
        $paidAtSale  = $ledger->derivePaidAtSale($customer);

        $payment = Payment::create([
            'customer_id'         => $customer->id,
            'amount'              => round((float) $amount, 2),
            'payment_method'      => $method,
            'reference_no'        => $clientRef,
            'notes'               => $notes,
            'received_by_user_id' => $receivedByUserId,
            'received_by_name'    => $receivedByName,
            'created_by'          => $user->id,
        ]);

        $ledger->recalculate($customer, $paidAtSale);

        return [
            'client_ref'   => $clientRef,
            'kind'         => 'payment',
            'status'       => 'synced',
            'server_id'    => $payment->id,
            'customer_id'  => $customer->id,
            'customer_due' => max(0.0, round((float) $customer->sales()->sum('due_amount'), 2)),
            'message'      => 'Payment sync ho gayi — baqaya update kar diya gaya hai.',
        ];
    }

    // ==========================================
    // Op: expense
    // ==========================================
    private function syncExpense(User $user, string $clientRef, array $payload, ?Carbon $clientCreatedAt): array
    {
        if (!$this->canDo($user, 'view expenses') || !$this->moduleOk($user, 'expenses')) {
            return $this->errorResult($clientRef, 'expense', 'Permission denied: expense dalne ki ijazat nahi hai.');
        }

        $existing = Expense::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'expense',
                'status'     => 'duplicate',
                'server_id'  => $existing->id,
                'message'    => 'Expense pehle sync ho chuka hai.',
            ];
        }

        $title    = trim((string) ($payload['title'] ?? ''));
        $category = trim((string) ($payload['category'] ?? ''));
        $amount   = $payload['amount'] ?? null;
        $method   = trim((string) ($payload['payment_method'] ?? 'cash'));

        if ($title === '' || mb_strlen($title) > 255) {
            return $this->errorResult($clientRef, 'expense', 'Expense title zaroori hai (max 255).');
        }
        if ($category === '' || mb_strlen($category) > 100) {
            return $this->errorResult($clientRef, 'expense', 'Expense category zaroori hai (max 100).');
        }
        if (!is_numeric($amount) || (float) $amount < 0.01) {
            return $this->errorResult($clientRef, 'expense', 'Expense amount ghalat hai.');
        }
        if (!in_array($method, array_column(self::EXPENSE_PAYMENT_METHODS, 'value'), true)) {
            return $this->errorResult($clientRef, 'expense', 'Expense payment method ghalat hai.');
        }

        $expenseDate = null;
        if (!empty($payload['expense_date'])) {
            try {
                $expenseDate = Carbon::parse((string) $payload['expense_date'])->toDateString();
            } catch (\Throwable) {
                return $this->errorResult($clientRef, 'expense', 'Expense date ghalat hai.');
            }
        } elseif ($clientCreatedAt) {
            $expenseDate = $clientCreatedAt->isFuture() ? today()->toDateString() : $clientCreatedAt->toDateString();
        } else {
            $expenseDate = today()->toDateString();
        }

        $reference = isset($payload['reference']) ? mb_substr(trim((string) $payload['reference']), 0, 255) : null;
        $notes     = isset($payload['notes']) ? mb_substr(trim((string) $payload['notes']), 0, 2000) : null;

        try {
            $expense = Expense::create([
                'title'          => $title,
                'category'       => $category,
                'amount'         => round((float) $amount, 2),
                'expense_date'   => $expenseDate,
                'payment_method' => $method,
                'reference'      => $reference,
                'notes'          => $notes,
                'created_by'     => $user->id,
                'client_ref'     => $clientRef,
            ]);
        } catch (QueryException $e) {
            $dup = Expense::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'expense',
                    'status'     => 'duplicate',
                    'server_id'  => $dup->id,
                    'message'    => 'Expense pehle sync ho chuka hai.',
                ];
            }
            throw $e;
        }

        return [
            'client_ref' => $clientRef,
            'kind'       => 'expense',
            'status'     => 'synced',
            'server_id'  => $expense->id,
            'message'    => 'Expense sync ho gaya.',
        ];
    }

    // ==========================================
    // Phase 2 helpers
    // ==========================================

    /** Admin Review row banayein (caller ke transaction ke andar). */
    private function createReview(
        string $type,
        int $productId,
        ?int $locationId,
        float $requested,
        float $available,
        float $shortfall,
        ?int $saleId = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): OfflineSyncReview {
        return OfflineSyncReview::create([
            'type'           => $type,
            'sale_id'        => $saleId,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'product_id'     => $productId,
            'location_id'    => $locationId,
            'requested_qty'  => round($requested, 2),
            'available_qty'  => round($available, 2),
            'shortfall_qty'  => round($shortfall, 2),
            'status'         => OfflineSyncReview::STATUS_PENDING,
        ]);
    }

    private function reviewDetails(array $rows): array
    {
        return collect($rows)->map(fn ($r) => [
            'product_id'    => $r['product_id'],
            'product_name'  => Product::find($r['product_id'])?->name ?? '',
            'requested_qty' => $r['requested_qty'],
            'available_qty' => $r['available_qty'],
            'shortfall_qty' => $r['shortfall_qty'],
        ])->values()->all();
    }

    private function normalizeName(string $name): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($name)));
    }

    /** Supplier resolve: [?int $id, ?string $error] */
    private function resolveSupplierId(array $payload, array $tempIdMap): array
    {
        $rawId = $payload['supplier_id'] ?? null;

        if (is_numeric($rawId) && (int) $rawId > 0) {
            $supplier = Supplier::find((int) $rawId); // tenant scope
            if (!$supplier) {
                return [null, 'Supplier nahi mila — dusre account ka supplier sync nahi ho sakta.'];
            }
            return [$supplier->id, null];
        }

        $tempId = '';
        if (is_string($rawId) && trim($rawId) !== '') {
            $tempId = trim($rawId);
        } elseif (!empty($payload['temp_supplier_id'])) {
            $tempId = trim((string) $payload['temp_supplier_id']);
        }

        if ($tempId !== '') {
            if (isset($tempIdMap[$tempId])) {
                return [(int) $tempIdMap[$tempId], null];
            }
            return [null, 'Temp supplier nahi mila — supplier wali op purchase se pehle bhejein.'];
        }

        return [null, 'Supplier zaroori hai.'];
    }

    // ==========================================
    // Op: supplier
    // ==========================================
    private function syncSupplier(User $user, string $clientRef, array $payload, array &$tempIdMap): array
    {
        if (!$this->canDo($user, 'view purchases') || !$this->moduleOk($user, 'purchases')) {
            return $this->errorResult($clientRef, 'supplier', 'Permission denied: supplier banane ki ijazat nahi hai.');
        }

        $name        = trim((string) ($payload['name'] ?? ''));
        $companyName = trim((string) ($payload['company_name'] ?? '')) ?: null;
        $phone       = trim((string) ($payload['phone'] ?? '')) ?: null;
        $email       = trim((string) ($payload['email'] ?? '')) ?: null;
        $tempId      = trim((string) ($payload['temp_id'] ?? $payload['temp_supplier_id'] ?? ''));

        if ($name === '' || mb_strlen($name) > 255) {
            return $this->errorResult($clientRef, 'supplier', 'Supplier ka naam zaroori hai (max 255).');
        }
        if ($phone !== null && mb_strlen($phone) > 30) {
            return $this->errorResult($clientRef, 'supplier', 'Supplier phone number bohat lamba hai.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->errorResult($clientRef, 'supplier', 'Supplier email ghalat hai.');
        }

        // Dedupe: phone ho to (tenant, phone), warna (tenant, normalized name)
        $existing = null;
        if ($phone !== null) {
            $existing = Supplier::where('phone', $phone)->first();
        } else {
            $target = $this->normalizeName($name);
            $existing = Supplier::all()->first(fn ($sup) => $this->normalizeName($sup->name) === $target);
        }

        if ($existing) {
            if ($tempId !== '') {
                $tempIdMap[$tempId] = $existing->id;
            }
            return [
                'client_ref' => $clientRef,
                'kind'       => 'supplier',
                'status'     => 'duplicate',
                'temp_id'    => $tempId !== '' ? $tempId : null,
                'server_id'  => $existing->id,
                'message'    => 'Supplier pehle mojood hai — wahi supplier istemal hoga.',
                'supplier'   => ['id' => $existing->id, 'name' => $existing->name, 'phone' => $existing->phone ?? ''],
            ];
        }

        $supplier = Supplier::create([
            'name'         => $name,
            'company_name' => $companyName,
            'phone'        => $phone,
            'email'        => $email,
            'address'      => isset($payload['address']) ? trim((string) $payload['address']) : null,
            'notes'        => isset($payload['notes']) ? trim((string) $payload['notes']) : null,
            'is_active'    => true,
        ]);

        if ($tempId !== '') {
            $tempIdMap[$tempId] = $supplier->id;
        }

        return [
            'client_ref' => $clientRef,
            'kind'       => 'supplier',
            'status'     => 'synced',
            'temp_id'    => $tempId !== '' ? $tempId : null,
            'server_id'  => $supplier->id,
            'supplier'   => ['id' => $supplier->id, 'name' => $supplier->name, 'phone' => $supplier->phone ?? ''],
        ];
    }

    // ==========================================
    // Op: purchase
    // ==========================================
    private function syncPurchase(User $user, string $clientRef, array $payload, ?Carbon $clientCreatedAt, array $tempIdMap): array
    {
        if (!$this->canDo($user, 'view purchases') || !$this->moduleOk($user, 'purchases')) {
            return $this->errorResult($clientRef, 'purchase', 'Permission denied: purchase banane ki ijazat nahi hai.');
        }

        $existing = Purchase::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref'  => $clientRef,
                'kind'        => 'purchase',
                'status'      => 'duplicate',
                'server_id'   => $existing->id,
                'purchase_no' => $existing->purchase_no,
                'message'     => 'Purchase pehle sync ho chuki hai.',
            ];
        }

        [$supplierId, $supplierError] = $this->resolveSupplierId($payload, $tempIdMap);
        if ($supplierError) {
            return $this->errorResult($clientRef, 'purchase', $supplierError);
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return $this->errorResult($clientRef, 'purchase', 'Purchase mein kam az kam aik item zaroori hai.');
        }

        $items = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                return $this->errorResult($clientRef, 'purchase', 'Purchase item ghalat hai.');
            }
            $productName = trim((string) ($raw['product_name'] ?? ''));
            $qty         = $raw['quantity'] ?? null;
            $price       = $raw['unit_price'] ?? null;
            if ($productName === '' || mb_strlen($productName) > 255) {
                return $this->errorResult($clientRef, 'purchase', 'Item ka naam zaroori hai (max 255).');
            }
            if (!is_numeric($qty) || (float) $qty < 0.01) {
                return $this->errorResult($clientRef, 'purchase', 'Item quantity ghalat hai (' . $productName . ').');
            }
            if (!is_numeric($price) || (float) $price < 0) {
                return $this->errorResult($clientRef, 'purchase', 'Item price ghalat hai (' . $productName . ').');
            }
            $items[] = [
                'product_id'   => is_numeric($raw['product_id'] ?? null) ? (int) $raw['product_id'] : null,
                'product_name' => $productName,
                'quantity'     => (float) $qty,
                'unit'         => isset($raw['unit']) ? mb_substr(trim((string) $raw['unit']), 0, 30) : null,
                'unit_price'   => (float) $price,
            ];
        }

        $paidAmount = $payload['paid_amount'] ?? 0;
        if (!is_numeric($paidAmount) || (float) $paidAmount < 0) {
            return $this->errorResult($clientRef, 'purchase', 'Paid amount ghalat hai.');
        }
        $paymentMethod = trim((string) ($payload['payment_method'] ?? 'cash'));
        if (!in_array($paymentMethod, ['cash', 'bank', 'cheque', 'online'], true)) {
            $paymentMethod = 'cash';
        }

        $purchaseDate = null;
        $dateSource = $clientCreatedAt;
        if (!empty($payload['purchase_date'])) {
            try {
                $dateSource = Carbon::parse((string) $payload['purchase_date']);
            } catch (\Throwable) {
                return $this->errorResult($clientRef, 'purchase', 'Purchase date ghalat hai.');
            }
        }
        $purchaseDate = $dateSource
            ? ($dateSource->isFuture() ? today()->toDateString() : $dateSource->toDateString())
            : today()->toDateString();

        $purchaseService = app(PurchaseService::class);
        try {
            $purchase = $purchaseService->createPurchase([
                'supplier_id'         => $supplierId,
                'supplier_invoice_no' => isset($payload['supplier_invoice_no']) ? mb_substr(trim((string) $payload['supplier_invoice_no']), 0, 100) : null,
                'purchase_date'       => $purchaseDate,
                'notes'               => isset($payload['notes']) ? trim((string) $payload['notes']) : null,
                'items'               => $items,
            ], $user, [
                'client_ref'           => $clientRef,
                'paid_amount'          => (float) $paidAmount,
                'payment_method'       => $paymentMethod,
                'payment_reference_no' => isset($payload['payment_reference_no']) ? mb_substr(trim((string) $payload['payment_reference_no']), 0, 100) : null,
            ]);
        } catch (QueryException $e) {
            $dup = Purchase::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                return [
                    'client_ref'  => $clientRef,
                    'kind'        => 'purchase',
                    'status'      => 'duplicate',
                    'server_id'   => $dup->id,
                    'purchase_no' => $dup->purchase_no,
                    'message'     => 'Purchase pehle sync ho chuki hai.',
                ];
            }
            throw $e;
        }

        return [
            'client_ref'   => $clientRef,
            'kind'         => 'purchase',
            'status'       => 'synced',
            'server_id'    => $purchase->id,
            'purchase_no'  => $purchase->purchase_no,
            'supplier_id'  => $purchase->supplier_id,
            'total_amount' => (float) $purchase->total_amount,
            'paid_amount'  => (float) $purchase->paid_amount,
            'due_amount'   => (float) $purchase->due_amount,
            'message'      => 'Purchase sync ho gayi. Stock Main Warehouse mein automatic plus ho gaya hai.'
                . (!empty($purchaseService->unmatchedNames())
                    ? ' Note: ' . implode(', ', $purchaseService->unmatchedNames()) . ' ka product match nahi mila, un ka stock plus nahi hua.'
                    : ''),
        ];
    }

    // ==========================================
    // Op: purchase_payment
    // ==========================================
    private function syncPurchasePayment(User $user, string $clientRef, array $payload, ?Carbon $clientCreatedAt): array
    {
        if (!$this->canDo($user, 'view purchases') || !$this->moduleOk($user, 'purchases')) {
            return $this->errorResult($clientRef, 'purchase_payment', 'Permission denied: supplier payment ki ijazat nahi hai.');
        }

        $existing = PurchasePayment::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'purchase_payment',
                'status'     => 'duplicate',
                'server_id'  => $existing->id,
                'message'    => 'Supplier payment pehle sync ho chuki hai.',
            ];
        }

        // Purchase resolve: real id ya offline purchase ka client_ref
        $purchase = null;
        if (is_numeric($payload['purchase_id'] ?? null)) {
            $purchase = Purchase::find((int) $payload['purchase_id']); // tenant scope
        } elseif (!empty($payload['purchase_client_ref'])) {
            $purchase = Purchase::where('tenant_id', $user->tenant_id)
                ->where('client_ref', trim((string) $payload['purchase_client_ref']))
                ->first();
        }
        if (!$purchase) {
            return $this->errorResult($clientRef, 'purchase_payment', 'Purchase nahi mili — dusre account ki purchase sync nahi ho sakti.');
        }

        $amount = $payload['amount'] ?? null;
        if (!is_numeric($amount) || (float) $amount < 0.01) {
            return $this->errorResult($clientRef, 'purchase_payment', 'Payment amount ghalat hai.');
        }
        $amount = round((float) $amount, 2);

        $method = trim((string) ($payload['payment_method'] ?? 'cash'));
        if (!in_array($method, ['cash', 'bank', 'cheque', 'online'], true)) {
            $method = 'cash';
        }

        $paidAt = now();
        if (!empty($payload['paid_at'])) {
            try {
                $paidAt = Carbon::parse((string) $payload['paid_at']);
            } catch (\Throwable) {
                return $this->errorResult($clientRef, 'purchase_payment', 'Payment date ghalat hai.');
            }
        } elseif ($clientCreatedAt) {
            $paidAt = $clientCreatedAt->isFuture() ? now() : $clientCreatedAt;
        }

        $dueBefore = (float) $purchase->due_amount;

        try {
            $payment = PurchasePayment::create([
                'purchase_id'    => $purchase->id,
                'supplier_id'    => $purchase->supplier_id,
                'amount'         => $amount,
                'payment_method' => $method,
                'reference_no'   => isset($payload['reference_no']) ? mb_substr(trim((string) $payload['reference_no']), 0, 100) : null,
                'paid_at'        => $paidAt,
                'notes'          => isset($payload['notes']) && trim((string) $payload['notes']) !== ''
                    ? mb_substr(trim((string) $payload['notes']), 0, 500)
                    : 'Offline Supplier Payment',
                'created_by'     => $user->id,
                'client_ref'     => $clientRef,
            ]);
        } catch (QueryException $e) {
            $dup = PurchasePayment::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'purchase_payment',
                    'status'     => 'duplicate',
                    'server_id'  => $dup->id,
                    'message'    => 'Supplier payment pehle sync ho chuki hai.',
                ];
            }
            throw $e;
        }

        $purchase->recalculate();
        $purchase->refresh();

        // Supplier email (online flow jaisa, best-effort) — commit ke baad
        DB::afterCommit(fn () => $this->sendPurchasePaymentEmail($payment->fresh()));

        $advance = round(max(0.0, $amount - $dueBefore), 2);

        return [
            'client_ref'   => $clientRef,
            'kind'         => 'purchase_payment',
            'status'       => 'synced',
            'server_id'    => $payment->id,
            'purchase_id'  => $purchase->id,
            'supplier_due' => (float) $purchase->due_amount,
            'advance'      => $advance,
            'message'      => $advance > 0
                ? 'Payment sync ho gayi — due se zyada raqam advance mein chali gayi hai.'
                : 'Supplier payment sync ho gayi — due update kar diya gaya hai.',
        ];
    }

    // ==========================================
    // Op: sale_return
    // ==========================================
    private function syncSaleReturn(User $user, string $clientRef, array $payload): array
    {
        if (!$this->canDo($user, 'view sale returns') || !$this->moduleOk($user, 'returns')) {
            return $this->errorResult($clientRef, 'sale_return', 'Permission denied: sale return ki ijazat nahi hai.');
        }

        $existing = SaleReturn::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'sale_return',
                'status'     => 'duplicate',
                'server_id'  => $existing->id,
                'return_no'  => $existing->return_no,
                'message'    => 'Sale return pehle sync ho chuka hai.',
            ];
        }

        // Sale resolve: real id ya offline sale ka client_ref (usi batch ki sale bhi chalegi)
        $sale = null;
        if (is_numeric($payload['sale_id'] ?? null)) {
            $sale = Sale::find((int) $payload['sale_id']); // tenant scope
        } elseif (!empty($payload['sale_client_ref'])) {
            $sale = Sale::where('tenant_id', $user->tenant_id)
                ->where('client_ref', trim((string) $payload['sale_client_ref']))
                ->first();
        }
        if (!$sale) {
            return $this->errorResult($clientRef, 'sale_return', 'Sale nahi mili — dusre account ki sale return nahi ho sakti.');
        }

        // Driver sirf apni sales return kar sakta hai (online rule)
        if ($user->hasRole('Driver') && (int) $sale->driver_id !== (int) $user->id) {
            return $this->errorResult($clientRef, 'sale_return', 'Aap sirf apni sales return kar sakte hain.');
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return $this->errorResult($clientRef, 'sale_return', 'Return mein kam az kam aik item zaroori hai.');
        }

        $items = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $qty = $raw['quantity'] ?? null;
            if (!is_numeric($qty) || (float) $qty <= 0) {
                continue;
            }
            $item = ['quantity' => (float) $qty];
            if (is_numeric($raw['sale_item_id'] ?? null)) {
                $item['sale_item_id'] = (int) $raw['sale_item_id'];
            }
            if (is_numeric($raw['product_id'] ?? null)) {
                $item['product_id'] = (int) $raw['product_id'];
            }
            if (!isset($item['sale_item_id']) && !isset($item['product_id'])) {
                return $this->errorResult($clientRef, 'sale_return', 'Return item ghalat hai.');
            }
            $items[] = $item;
        }
        if (count($items) === 0) {
            return $this->errorResult($clientRef, 'sale_return', 'Return quantity durust likhein.');
        }

        $refundMethod = trim((string) ($payload['refund_method'] ?? ''));
        if (!in_array($refundMethod, ['cash', 'bank', 'udhaar'], true)) {
            $refundMethod = (float) $sale->due_amount > 0 ? 'udhaar' : 'cash';
        }

        try {
            $result = app(SaleReturnService::class)->createReturn(
                $sale,
                $items,
                $refundMethod,
                isset($payload['notes']) ? mb_substr(trim((string) $payload['notes']), 0, 500) : null,
                $user,
                ['cap_excess' => true, 'client_ref' => $clientRef]
            );
        } catch (QueryException $e) {
            $dup = SaleReturn::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'sale_return',
                    'status'     => 'duplicate',
                    'server_id'  => $dup->id,
                    'return_no'  => $dup->return_no,
                    'message'    => 'Sale return pehle sync ho chuka hai.',
                ];
            }
            throw $e;
        }

        $saleReturn = $result['return'];
        $excesses   = $result['excesses'];

        foreach ($excesses as $ex) {
            $this->createReview(
                OfflineSyncReview::TYPE_RETURN_EXCESS,
                $ex['product_id'],
                $sale->location_id,
                $ex['requested_qty'],
                $ex['available_qty'],
                $ex['shortfall_qty'],
                $sale->id,
                $saleReturn ? SaleReturn::class : null,
                $saleReturn?->id
            );
        }

        $hasExcess = count($excesses) > 0;

        return [
            'client_ref'   => $clientRef,
            'kind'         => 'sale_return',
            'status'       => $hasExcess ? 'review' : 'synced',
            'server_id'    => $saleReturn?->id,
            'return_no'    => $saleReturn?->return_no,
            'sale_id'      => $sale->id,
            'total_amount' => $result['total'],
            'sale_due'     => (float) $sale->fresh()->due_amount,
            'excesses'     => $this->reviewDetails($excesses),
            'message'      => $hasExcess
                ? ($saleReturn
                    ? 'Return sync ho gaya lekin kuch quantity zyada thi — zyada hissa Admin Review mein gaya hai.'
                    : 'Return quantity returnable se zyada thi — poora return Admin Review mein gaya hai.')
                : 'Sale return sync ho gaya — stock aur baqaya update kar diye gaye hain.',
        ];
    }

    // ==========================================
    // Op: stock_assignment
    // ==========================================
    private function syncStockAssignment(User $user, string $clientRef, array $payload, ?Carbon $clientCreatedAt, array $tempIdMap = []): array
    {
        if (!$this->canDo($user, 'view assign-stock') || !$this->moduleOk($user, 'fleet')) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Permission denied: stock assign karne ki ijazat nahi hai.');
        }

        // Dedupe: assignment client_ref ya usi ref ke movements (merged assignment case)
        $existing = StockAssignment::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if (!$existing) {
            $movement = StockMovement::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->where('reference_type', StockAssignment::class)
                ->first();
            if ($movement) {
                $existing = StockAssignment::find($movement->reference_id);
            }
        }
        if ($existing) {
            return [
                'client_ref'    => $clientRef,
                'kind'          => 'stock_assignment',
                'status'        => 'duplicate',
                'server_id'     => $existing->id,
                'assignment_no' => $existing->assignment_no,
                'message'       => 'Stock assignment pehle sync ho chuki hai.',
            ];
        }

        [$fromLocationId, $fromError] = app(MasterDataService::class)
            ->resolveFk($payload['from_location_id'] ?? null, Location::class, $tempIdMap, 'Warehouse location');
        if ($fromError || !$fromLocationId) {
            return $this->errorResult($clientRef, 'stock_assignment', $fromError ?? 'Warehouse location zaroori hai.');
        }
        $fromLocation = Location::find($fromLocationId); // tenant scope
        if (!$fromLocation || !$fromLocation->is_active) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Warehouse location nahi mili — dusre account ki location sync nahi ho sakti.');
        }

        [$vehicleId, $vehicleError] = app(MasterDataService::class)
            ->resolveFk($payload['vehicle_id'] ?? null, Vehicle::class, $tempIdMap, 'Vehicle');
        if ($vehicleError || !$vehicleId) {
            return $this->errorResult($clientRef, 'stock_assignment', $vehicleError ?? 'Vehicle zaroori hai.');
        }
        $vehicle = Vehicle::find($vehicleId); // tenant scope
        if (!$vehicle || !$vehicle->is_active) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Vehicle nahi mili — dusre account ki vehicle sync nahi ho sakti.');
        }
        if (!$vehicle->location_id) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Is gaari ki location set nahi hai. Pehle gaari ki location set karein.');
        }
        if ((int) $vehicle->location_id === (int) $fromLocation->id) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Warehouse aur gaari ki location aik jaisi nahi ho sakti.');
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return $this->errorResult($clientRef, 'stock_assignment', 'Assignment mein kam az kam aik item zaroori hai.');
        }

        $items = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                return $this->errorResult($clientRef, 'stock_assignment', 'Item ka product ghalat hai.');
            }
            [$productId, $productError] = app(MasterDataService::class)
                ->resolveFk($raw['product_id'] ?? null, Product::class, $tempIdMap, 'Product');
            if ($productError || !$productId) {
                return $this->errorResult($clientRef, 'stock_assignment', $productError ?? 'Item ka product ghalat hai.');
            }
            $product = Product::find($productId); // tenant scope
            if (!$product) {
                return $this->errorResult($clientRef, 'stock_assignment', 'Product nahi mila — dusre account ka product sync nahi ho sakta.');
            }
            $qty = $raw['quantity'] ?? null;
            if (!is_numeric($qty) || (float) $qty < 0.01) {
                return $this->errorResult($clientRef, 'stock_assignment', 'Item quantity ghalat hai (' . $product->name . ').');
            }
            $items[] = ['product_id' => $product->id, 'quantity' => (float) $qty,
                'unit_type' => in_array($raw['unit_type'] ?? '', ['retail', 'wholesale'], true) ? $raw['unit_type'] : 'retail'];
        }

        $assignmentDate = today()->toDateString();
        $dateSource = $clientCreatedAt;
        if (!empty($payload['assignment_date'])) {
            try {
                $dateSource = Carbon::parse((string) $payload['assignment_date']);
            } catch (\Throwable) {
                return $this->errorResult($clientRef, 'stock_assignment', 'Assignment date ghalat hai.');
            }
        }
        if ($dateSource) {
            $assignmentDate = $dateSource->isFuture() ? today()->toDateString() : $dateSource->toDateString();
        }

        $result = app(StockAssignmentService::class)->assignStock([
            'from_location_id' => $fromLocation->id,
            'vehicle_id'       => $vehicle->id,
            'assignment_date'  => $assignmentDate,
            'items'            => $items,
            'notes'            => isset($payload['notes']) ? mb_substr(trim((string) $payload['notes']), 0, 500) : null,
        ], $user, [
            'partial'    => true,
            'client_ref' => $clientRef,
        ]);

        $assignment = $result['assignment'];
        $shortfalls = $result['shortfalls'];

        foreach ($shortfalls as $sf) {
            $this->createReview(
                OfflineSyncReview::TYPE_ASSIGNMENT_SHORT,
                $sf['product_id'],
                $fromLocation->id,
                $sf['requested_qty'],
                $sf['available_qty'],
                $sf['shortfall_qty'],
                null,
                $assignment ? StockAssignment::class : null,
                $assignment?->id
            );
        }

        $hasShortfall = count($shortfalls) > 0;

        return [
            'client_ref'    => $clientRef,
            'kind'          => 'stock_assignment',
            'status'        => $hasShortfall ? 'review' : 'synced',
            'server_id'     => $assignment?->id,
            'assignment_no' => $assignment?->assignment_no,
            'moved_total'   => $result['moved_total'],
            'shortfalls'    => $this->reviewDetails($shortfalls),
            'message'       => $hasShortfall
                ? ($assignment
                    ? 'Assignment sync ho gayi lekin warehouse stock kam tha — kami Admin Review mein gayi hai.'
                    : 'Warehouse stock bilkul nahi tha — assignment Admin Review mein gayi hai.')
                : 'Stock assignment sync ho gayi.',
        ];
    }

    // ==========================================
    // Op: stock_return
    // ==========================================
    private function syncStockReturn(User $user, string $clientRef, array $payload): array
    {
        if (!$this->canDo($user, 'view assign-stock') || !$this->moduleOk($user, 'fleet')) {
            return $this->errorResult($clientRef, 'stock_return', 'Permission denied: stock return ki ijazat nahi hai.');
        }

        // Dedupe: is client_ref ke return movements pehle se hain?
        $existingMovement = StockMovement::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existingMovement) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'stock_return',
                'status'     => 'duplicate',
                'server_id'  => $existingMovement->reference_id,
                'message'    => 'Stock return pehle sync ho chuka hai.',
            ];
        }

        // Assignment resolve: real id ya offline assignment ka client_ref
        $assignment = null;
        if (is_numeric($payload['assignment_id'] ?? null)) {
            $assignment = StockAssignment::find((int) $payload['assignment_id']); // tenant scope
        } elseif (!empty($payload['assignment_client_ref'])) {
            $ref = trim((string) $payload['assignment_client_ref']);
            $assignment = StockAssignment::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $ref)
                ->first();
            if (!$assignment) {
                $movement = StockMovement::where('tenant_id', $user->tenant_id)
                    ->where('client_ref', $ref)
                    ->where('reference_type', StockAssignment::class)
                    ->first();
                if ($movement) {
                    $assignment = StockAssignment::find($movement->reference_id);
                }
            }
        }
        if (!$assignment) {
            return $this->errorResult($clientRef, 'stock_return', 'Assignment nahi mili — dusre account ki assignment sync nahi ho sakti.');
        }
        if ($assignment->status === 'returned') {
            return $this->errorResult($clientRef, 'stock_return', 'Ye assignment pehle hi mukammal wapas ho chuki hai.');
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return $this->errorResult($clientRef, 'stock_return', 'Return mein kam az kam aik item zaroori hai.');
        }

        $items = [];
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $qty = $raw['quantity'] ?? null;
            if (!is_numeric($qty) || (float) $qty <= 0) {
                continue;
            }
            $item = ['quantity' => (float) $qty];
            if (is_numeric($raw['assignment_item_id'] ?? null)) {
                $item['assignment_item_id'] = (int) $raw['assignment_item_id'];
            }
            if (is_numeric($raw['product_id'] ?? null)) {
                $item['product_id'] = (int) $raw['product_id'];
            }
            if (!isset($item['assignment_item_id']) && !isset($item['product_id'])) {
                return $this->errorResult($clientRef, 'stock_return', 'Return item ghalat hai.');
            }
            $items[] = $item;
        }
        if (count($items) === 0) {
            return $this->errorResult($clientRef, 'stock_return', 'Return quantity durust likhein.');
        }

        $result = app(StockAssignmentService::class)->processStockReturn(
            $assignment,
            $items,
            $user,
            ['client_ref' => $clientRef]
        );

        $excesses = $result['excesses'];
        foreach ($excesses as $ex) {
            $this->createReview(
                OfflineSyncReview::TYPE_STOCK_RETURN_EXCESS,
                $ex['product_id'],
                $assignment->from_location_id,
                $ex['requested_qty'],
                $ex['available_qty'],
                $ex['shortfall_qty'],
                null,
                StockAssignment::class,
                $assignment->id
            );
        }

        if ($result['moved_total'] <= 0 && count($excesses) === 0) {
            return $this->errorResult($clientRef, 'stock_return', 'Gaari par wapas karne ke liye stock mojood nahi hai.');
        }

        $hasExcess = count($excesses) > 0;

        return [
            'client_ref'    => $clientRef,
            'kind'          => 'stock_return',
            'status'        => $hasExcess ? 'review' : 'synced',
            'server_id'     => $assignment->id,
            'assignment_no' => $assignment->assignment_no,
            'moved_total'   => $result['moved_total'],
            'excesses'      => $this->reviewDetails($excesses),
            'message'       => $hasExcess
                ? 'Stock return sync ho gaya lekin kuch quantity zyada thi — zyada hissa Admin Review mein gaya hai.'
                : 'Stock return sync ho gaya — stock warehouse wapas aa gaya hai.',
        ];
    }

    // ==========================================
    // Op: stock_adjustment
    // ==========================================
    private function syncStockAdjustment(User $user, string $clientRef, array $payload, array $tempIdMap = []): array
    {
        if (!$this->canDo($user, 'view stock') || !$this->moduleOk($user, 'inventory')) {
            return $this->errorResult($clientRef, 'stock_adjustment', 'Permission denied: stock adjustment ki ijazat nahi hai.');
        }

        $existingMovement = StockMovement::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existingMovement) {
            return [
                'client_ref' => $clientRef,
                'kind'       => 'stock_adjustment',
                'status'     => 'duplicate',
                'server_id'  => $existingMovement->id,
                'message'    => 'Stock adjustment pehle sync ho chuka hai.',
            ];
        }

        [$locationId, $locationError] = app(MasterDataService::class)
            ->resolveFk($payload['location_id'] ?? null, Location::class, $tempIdMap, 'Location');
        if ($locationError || !$locationId) {
            return $this->errorResult($clientRef, 'stock_adjustment', $locationError ?? 'Location zaroori hai.');
        }
        $location = Location::find($locationId); // tenant scope
        if (!$location || !$location->is_active) {
            return $this->errorResult($clientRef, 'stock_adjustment', 'Location nahi mili — dusre account ki location sync nahi ho sakti.');
        }

        [$productId, $productError] = app(MasterDataService::class)
            ->resolveFk($payload['product_id'] ?? null, Product::class, $tempIdMap, 'Product');
        if ($productError || !$productId) {
            return $this->errorResult($clientRef, 'stock_adjustment', $productError ?? 'Product zaroori hai.');
        }
        $product = Product::find($productId); // tenant scope
        if (!$product) {
            return $this->errorResult($clientRef, 'stock_adjustment', 'Product nahi mila — dusre account ka product sync nahi ho sakta.');
        }

        $type = trim((string) ($payload['type'] ?? ''));
        if (!in_array($type, ['manual_in', 'manual_out'], true)) {
            return $this->errorResult($clientRef, 'stock_adjustment', 'Adjustment type ghalat hai (manual_in ya manual_out).');
        }

        $qty = $payload['quantity'] ?? null;
        if (!is_numeric($qty) || (float) $qty < 0.01) {
            return $this->errorResult($clientRef, 'stock_adjustment', 'Adjustment quantity ghalat hai.');
        }
        $qty = round((float) $qty, 2);

        $notes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
            ? mb_substr(trim((string) $payload['notes']), 0, 500)
            : 'Offline stock adjustment';

        $stock = Stock::firstOrCreate(
            ['location_id' => $location->id, 'product_id' => $product->id],
            ['quantity' => 0]
        );
        $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

        $applied  = $qty;
        $excesses = [];

        if ($type === 'manual_out' && $qty > (float) $stock->quantity + 0.0001) {
            $available = (float) $stock->quantity;
            $excesses[] = [
                'product_id'    => $product->id,
                'requested_qty' => $qty,
                'available_qty' => round($available, 2),
                'shortfall_qty' => round($qty - $available, 2),
            ];
            $applied = $available;
        }

        if ($applied > 0) {
            if ($type === 'manual_in') {
                $stock->increment('quantity', $applied);
            } else {
                $stock->decrement('quantity', $applied);
            }

            StockMovement::create([
                'from_location_id' => $type === 'manual_out' ? $location->id : null,
                'to_location_id'   => $type === 'manual_in' ? $location->id : null,
                'product_id'       => $product->id,
                'quantity'         => $applied,
                'type'             => $type,
                'created_by'       => $user->id,
                'notes'            => $notes,
                'client_ref'       => $clientRef,
            ]);
        }

        foreach ($excesses as $ex) {
            $this->createReview(
                OfflineSyncReview::TYPE_ADJUSTMENT_SHORT,
                $ex['product_id'],
                $location->id,
                $ex['requested_qty'],
                $ex['available_qty'],
                $ex['shortfall_qty']
            );
        }

        $hasExcess = count($excesses) > 0;

        return [
            'client_ref'    => $clientRef,
            'kind'          => 'stock_adjustment',
            'status'        => $hasExcess ? 'review' : 'synced',
            'server_id'     => $stock->id,
            'applied_qty'   => round($applied, 2),
            'current_stock' => (float) $stock->fresh()->quantity,
            'excesses'      => $this->reviewDetails($excesses),
            'message'       => $hasExcess
                ? 'Adjustment sync ho gaya lekin stock kam tha — farq Admin Review mein gaya hai.'
                : 'Stock adjustment sync ho gaya.',
        ];
    }

    // ==========================================
    // Phase 3: Master data ops (create/update + conflict review)
    // ==========================================

    private function masterGateError(User $user, string $entity, string $clientRef, string $kind): ?array
    {
        [$permission, $module] = app(MasterDataService::class)->gate($entity);
        if (!$this->canDo($user, $permission) || !$this->moduleOk($user, $module)) {
            return $this->errorResult($clientRef, $kind, 'Permission denied: ' . app(MasterDataService::class)->entityLabel($entity) . ' ki ijazat nahi hai.');
        }
        return null;
    }

    private function syncMasterCreate(User $user, string $clientRef, string $entity, array $payload, array &$tempIdMap): array
    {
        $kind = $entity . '_create';
        if ($err = $this->masterGateError($user, $entity, $clientRef, $kind)) {
            return $err;
        }

        $service    = app(MasterDataService::class);
        $modelClass = $service->modelClass($entity);
        $tempId     = trim((string) ($payload['temp_id'] ?? ''));

        // Dedupe 1: client_ref
        $existing = $modelClass::where('tenant_id', $user->tenant_id)
            ->where('client_ref', $clientRef)
            ->first();
        if ($existing) {
            if ($tempId !== '') {
                $tempIdMap[$tempId] = $existing->id;
            }
            return [
                'client_ref' => $clientRef,
                'kind'       => $kind,
                'status'     => 'duplicate',
                'temp_id'    => $tempId !== '' ? $tempId : null,
                'server_id'  => $existing->id,
                'message'    => $service->entityLabel($entity) . ' pehle sync ho chuka hai.',
            ];
        }

        [$fields, $error] = $service->normalizeFields($entity, $payload, $user, $tempIdMap, false);
        if ($error) {
            return $this->errorResult($clientRef, $kind, $error);
        }

        // Dedupe 2: natural key (online uniqueness mirror)
        $natural = $service->findNaturalDuplicate($entity, $fields);
        if ($natural) {
            if ($tempId !== '') {
                $tempIdMap[$tempId] = $natural->id;
            }
            return [
                'client_ref' => $clientRef,
                'kind'       => $kind,
                'status'     => 'duplicate',
                'temp_id'    => $tempId !== '' ? $tempId : null,
                'server_id'  => $natural->id,
                'message'    => $service->entityLabel($entity) . ' pehle mojood hai — wahi record istemal hoga.',
            ];
        }

        try {
            $model = $service->create($entity, $fields, $clientRef);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->errorResult($clientRef, $kind, collect($e->errors())->flatten()->first() ?? 'Validation error.');
        } catch (QueryException $e) {
            $dup = $modelClass::where('tenant_id', $user->tenant_id)
                ->where('client_ref', $clientRef)
                ->first();
            if ($dup) {
                if ($tempId !== '') {
                    $tempIdMap[$tempId] = $dup->id;
                }
                return [
                    'client_ref' => $clientRef,
                    'kind'       => $kind,
                    'status'     => 'duplicate',
                    'temp_id'    => $tempId !== '' ? $tempId : null,
                    'server_id'  => $dup->id,
                    'message'    => $service->entityLabel($entity) . ' pehle sync ho chuka hai.',
                ];
            }
            throw $e;
        }

        if ($tempId !== '') {
            $tempIdMap[$tempId] = $model->id;
        }

        return [
            'client_ref' => $clientRef,
            'kind'       => $kind,
            'status'     => 'synced',
            'temp_id'    => $tempId !== '' ? $tempId : null,
            'server_id'  => $model->id,
            'message'    => $service->entityLabel($entity) . ' sync ho gaya.',
        ];
    }

    private function syncMasterUpdate(User $user, string $clientRef, string $entity, array $payload, array $tempIdMap): array
    {
        $kind = $entity . '_update';
        if ($err = $this->masterGateError($user, $entity, $clientRef, $kind)) {
            return $err;
        }

        $service    = app(MasterDataService::class);
        $modelClass = $service->modelClass($entity);

        // Record resolve: real id ya isi batch mein bana temp record
        $model = null;
        $viaTemp = false;
        $rawId = $payload['id'] ?? null;
        if (is_numeric($rawId) && (int) $rawId > 0) {
            $model = $modelClass::find((int) $rawId); // tenant scope
        } else {
            $tempId = trim((string) ($payload['temp_id'] ?? (is_string($rawId) ? $rawId : '')));
            if ($tempId !== '' && isset($tempIdMap[$tempId])) {
                $model = $modelClass::find((int) $tempIdMap[$tempId]);
                $viaTemp = $model !== null;
            }
        }
        if (!$model) {
            return $this->errorResult($clientRef, $kind, $service->entityLabel($entity) . ' nahi mila — dusre account ka record sync nahi ho sakta.');
        }

        [$fields, $error] = $service->normalizeFields($entity, $payload, $user, $tempIdMap, true);
        if ($error) {
            return $this->errorResult($clientRef, $kind, $error);
        }

        if ($uniqueErr = $service->uniqueError($entity, $fields, $model->id)) {
            return $this->errorResult($clientRef, $kind, $uniqueErr);
        }

        // Version check: temp record (isi batch mein bana) par check nahi —
        // wahi device dono ops ka author hai. Warna base_updated_at lazmi hai.
        if (!$viaTemp) {
            $baseRaw = trim((string) ($payload['base_updated_at'] ?? ''));
            if ($baseRaw === '') {
                return $this->errorResult($clientRef, $kind, 'Record ka version maloom nahi — pehle online sync/refresh karke phir tabdeeli karein.');
            }
            try {
                $base = Carbon::parse($baseRaw);
            } catch (\Throwable) {
                return $this->errorResult($clientRef, $kind, 'Record ka version ghalat hai.');
            }

            $serverUpdatedAt = $model->updated_at;
            $sameVersion = $serverUpdatedAt !== null
                && $base->copy()->startOfSecond()->equalTo($serverUpdatedAt->copy()->startOfSecond());

            if (!$sameVersion) {
                // Server record badal chuka hai — overwrite nahi, conflict review
                $diff = $service->diffFields($entity, $model, $fields);
                if (count($diff) === 0) {
                    return [
                        'client_ref' => $clientRef,
                        'kind'       => $kind,
                        'status'     => 'synced',
                        'server_id'  => $model->id,
                        'message'    => 'Tabdeeli server par pehle se mojood hai — koi farq nahi.',
                    ];
                }

                OfflineSyncReview::create([
                    'type'           => OfflineSyncReview::TYPE_MASTER_CONFLICT,
                    'reference_type' => $modelClass,
                    'reference_id'   => $model->id,
                    'product_id'     => $entity === 'product' ? $model->id : null,
                    'payload'        => [
                        'entity'            => $entity,
                        'entity_id'         => $model->id,
                        'entity_label'      => $service->recordLabel($entity, $model),
                        'fields'            => $diff,
                        'base_updated_at'   => $base->toIso8601String(),
                        'server_updated_at' => $serverUpdatedAt?->toIso8601String(),
                        'client_ref'        => $clientRef,
                        'synced_by'         => $user->id,
                        'synced_by_name'    => $user->name,
                    ],
                    'status'         => OfflineSyncReview::STATUS_PENDING,
                ]);

                return [
                    'client_ref' => $clientRef,
                    'kind'       => $kind,
                    'status'     => 'review',
                    'server_id'  => $model->id,
                    'message'    => 'Server par ye record pehle badal chuka hai — aap ki tabdeeli Admin Review mein gayi hai, server wali value abhi mehfooz hai.',
                ];
            }
        }

        try {
            $service->applyUpdate($entity, $model, $fields);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->errorResult($clientRef, $kind, collect($e->errors())->flatten()->first() ?? 'Validation error.');
        }

        return [
            'client_ref' => $clientRef,
            'kind'       => $kind,
            'status'     => 'synced',
            'server_id'  => $model->id,
            'message'    => $service->entityLabel($entity) . ' update sync ho gaya.',
        ];
    }

    // ==========================================
    // Op: user_create (Phase 3 — temp password server par banta hai)
    // ==========================================
    private function syncUserCreate(User $user, string $clientRef, array $payload, array &$tempIdMap): array
    {
        if (!$this->canDo($user, 'view users') || !$this->moduleOk($user, 'users')) {
            return $this->errorResult($clientRef, 'user_create', 'Permission denied: user banane ki ijazat nahi hai.');
        }

        $tempId = trim((string) ($payload['temp_id'] ?? ''));

        $existing = User::where('client_ref', $clientRef)->first();
        if ($existing) {
            if ($tempId !== '') {
                $tempIdMap[$tempId] = $existing->id;
            }
            return [
                'client_ref' => $clientRef,
                'kind'       => 'user_create',
                'status'     => 'duplicate',
                'temp_id'    => $tempId !== '' ? $tempId : null,
                'server_id'  => $existing->id,
                'message'    => 'User pehle sync ho chuka hai.',
            ];
        }

        $name  = trim((string) ($payload['name'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? '')) ?: null;
        $role  = trim((string) ($payload['role'] ?? ''));

        if ($name === '' || mb_strlen($name) > 255) {
            return $this->errorResult($clientRef, 'user_create', 'User ka naam zaroori hai (max 255).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->errorResult($clientRef, 'user_create', 'User email ghalat hai.');
        }
        if ($phone !== null && mb_strlen($phone) > 30) {
            return $this->errorResult($clientRef, 'user_create', 'Phone number bohat lamba hai.');
        }
        if ($role === '' || $role === 'Super Admin') {
            return $this->errorResult($clientRef, 'user_create', 'Role ghalat hai.');
        }

        // Role tenant-visible hona chahiye (UserController::visibleRoleRule mirror)
        $roleExists = \Spatie\Permission\Models\Role::where('name', $role)
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $user->tenant_id))
            ->exists();
        if (!$roleExists) {
            return $this->errorResult($clientRef, 'user_create', 'Role nahi mila — dusre account ka role sync nahi ho sakta.');
        }

        // Email global unique hai (online rule)
        $emailUser = User::where('email', $email)->first();
        if ($emailUser) {
            if ((int) $emailUser->tenant_id === (int) $user->tenant_id) {
                if ($tempId !== '') {
                    $tempIdMap[$tempId] = $emailUser->id;
                }
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'user_create',
                    'status'     => 'duplicate',
                    'temp_id'    => $tempId !== '' ? $tempId : null,
                    'server_id'  => $emailUser->id,
                    'message'    => 'Is email ka user pehle mojood hai — wahi user istemal hoga.',
                ];
            }
            return $this->errorResult($clientRef, 'user_create', 'Yeh email pehle se istemal mein hai.');
        }

        // Optional vehicle (Driver role ke liye) — temp vehicle bhi chalega
        [$vehicleId, $vehicleError] = app(MasterDataService::class)
            ->resolveFk($payload['vehicle_id'] ?? null, Vehicle::class, $tempIdMap, 'Vehicle');
        if ($vehicleError) {
            return $this->errorResult($clientRef, 'user_create', $vehicleError);
        }

        // Temporary password SERVER par banta hai — device par kabhi
        // plaintext password queue nahi hota. Pehle login par badalna lazmi.
        $tempPassword = \Illuminate\Support\Str::password(12, letters: true, numbers: true, symbols: false);

        try {
            $newUser = User::create([
                'tenant_id'            => $user->tenant_id,
                'branch_id'            => $user->branch_id,
                'name'                 => $name,
                'email'                => $email,
                'phone'                => $phone,
                'password'             => \Illuminate\Support\Facades\Hash::make($tempPassword),
                'is_driver'            => $role === 'Driver',
                'is_active'            => true,
                'client_ref'           => $clientRef,
                'must_change_password' => true,
            ]);
        } catch (QueryException $e) {
            $dup = User::where('client_ref', $clientRef)->first();
            if ($dup) {
                if ($tempId !== '') {
                    $tempIdMap[$tempId] = $dup->id;
                }
                return [
                    'client_ref' => $clientRef,
                    'kind'       => 'user_create',
                    'status'     => 'duplicate',
                    'temp_id'    => $tempId !== '' ? $tempId : null,
                    'server_id'  => $dup->id,
                    'message'    => 'User pehle sync ho chuka hai.',
                ];
            }
            throw $e;
        }

        $newUser->assignRole($role);

        if ($role === 'Driver' && $vehicleId) {
            $vehicle = Vehicle::find($vehicleId);
            if ($vehicle) {
                $vehicle->update([
                    'driver_id'    => $newUser->id,
                    'driver_name'  => $newUser->name,
                    'driver_phone' => $newUser->phone ?: $vehicle->driver_phone,
                ]);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        if ($tempId !== '') {
            $tempIdMap[$tempId] = $newUser->id;
        }

        return [
            'client_ref'    => $clientRef,
            'kind'          => 'user_create',
            'status'        => 'synced',
            'temp_id'       => $tempId !== '' ? $tempId : null,
            'server_id'     => $newUser->id,
            'temp_password' => $tempPassword,
            'message'       => 'User ban gaya hai. Temporary password user ko bata dein — pehle login par password badalna lazmi hoga.',
        ];
    }

    // ==========================================
    // Supplier payment email — PurchasePaymentController wala pattern
    // ==========================================
    private function sendPurchasePaymentEmail(PurchasePayment $payment): bool
    {
        $email = $payment->supplier?->email;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($email)->send(new PurchasePaymentMail($payment));
            $payment->update(['email_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning("Offline Purchase Payment #{$payment->id}: Email failed — " . $e->getMessage());
            return false;
        }
    }

    // ==========================================
    // Invoice email — SaleController wala pattern (best-effort)
    // ==========================================
    private function sendInvoiceEmail(Sale $sale): bool
    {
        $email = $sale->customer_email ?? $sale->customer?->email ?? null;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($email)->send(new SaleInvoiceMail($sale));
            $sale->update(['email_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning("Offline Sale #{$sale->invoice_no}: Email failed — " . $e->getMessage());
            return false;
        }
    }
}
