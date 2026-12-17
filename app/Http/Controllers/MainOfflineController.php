<?php

namespace App\Http\Controllers;

use App\Mail\SaleInvoiceMail;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Location;
use App\Models\OfflineSyncReview;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Services\SaleService;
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
    public const SNAPSHOT_VERSION = 1;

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
    public function bootstrap()
    {
        $user = auth()->user();

        if ($block = $this->offlineBlock($user)) {
            return response()->json($block, 403);
        }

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
                        'customer' => $this->syncCustomer($user, $clientRef, $payload, $tempIdMap),
                        'sale'     => $this->syncSale($user, $clientRef, $payload, $clientCreatedAt, $tempIdMap),
                        'payment'  => $this->syncPayment($user, $clientRef, $payload, $tempIdMap),
                        'expense'  => $this->syncExpense($user, $clientRef, $payload, $clientCreatedAt),
                        default    => [
                            'client_ref' => $clientRef,
                            'kind'       => $kind,
                            'status'     => 'error',
                            'message'    => 'Unknown kind — sirf sale, payment, customer, expense allowed hain.',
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

        $locations = collect();
        $products  = collect();
        $stock     = collect();

        if ($canSales) {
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
                    'unit'            => $p->unit,
                    'wholesale_unit'  => $p->wholesale_unit,
                    'category'        => $p->category,
                    'retail_price'    => (float) $p->retailPrice(),
                    'wholesale_price' => (float) $p->wholesalePrice(),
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
                'roles'       => $user->getRoleNames()->values()->all(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'can'         => [
                    'create_sale'     => $canSales,
                    'receive_payment' => $this->canDo($user, 'view baqaya') && $this->moduleOk($user, 'baqaya'),
                    'create_customer' => $canBaqaya,
                    'create_expense'  => $canExpenses,
                    'view_stock'      => $this->canDo($user, 'view stock') && $this->moduleOk($user, 'inventory'),
                    'resolve_reviews' => $this->canDo($user, 'view stock'),
                ],
            ],
            'locations' => $locations->map(fn ($l) => [
                'id'        => $l->id,
                'name'      => $l->name,
                'type'      => $l->type,
                'branch_id' => $l->branch_id,
            ])->values(),
            'products'  => $products,
            'stock'     => $stock,
            'customers' => $customers,
            'expense_categories'       => $canExpenses ? $expenseCategories : [],
            'expense_payment_methods'  => $canExpenses ? self::EXPENSE_PAYMENT_METHODS : [],
            'payment_methods'          => self::PAYMENT_METHODS,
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

        // Location (tenant-scoped + accessible)
        $locationId = $payload['location_id'] ?? null;
        if (!is_numeric($locationId)) {
            return $this->errorResult($clientRef, 'sale', 'Location zaroori hai.');
        }
        $location = Location::find((int) $locationId);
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
            if (!is_array($raw) || !is_numeric($raw['product_id'] ?? null)) {
                return $this->errorResult($clientRef, 'sale', 'Item ka product ghalat hai.');
            }
            $product = Product::find((int) $raw['product_id']); // tenant scope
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
