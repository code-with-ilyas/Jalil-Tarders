<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ShopOrder;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Driver Shop Orders — driver mobile se shop orders leta hai,
 * admin ko Live Board par nazar ate hain. Offline orders
 * DriverController::offlineSync ke shop_order ops se ate hain.
 */
class DriverShopOrderController extends Controller
{
    // ── Mere Orders (index) ──────────────────────────────────────

    public function index()
    {
        $this->ensureModule();

        $user = auth()->user();

        $orders = ShopOrder::where('driver_id', $user->id)
            ->with(['customer', 'items', 'convertedSale'])
            ->latest('id')
            ->limit(50)
            ->get();

        $summary = [
            'todayCount'   => ShopOrder::where('driver_id', $user->id)
                ->whereDate('created_at', today())->count(),
            'pendingCount' => ShopOrder::where('driver_id', $user->id)
                ->where('status', ShopOrder::STATUS_PENDING)->count(),
            'todayValue'   => (float) ShopOrder::where('driver_id', $user->id)
                ->whereDate('created_at', today())
                ->where('status', '!=', ShopOrder::STATUS_CANCELLED)
                ->sum('total'),
        ];

        return view('driver.orders.index', compact('orders', 'summary'));
    }

    // ── Order Lena (create) ──────────────────────────────────────

    public function create(Request $request)
    {
        $this->ensureModule();

        return view('driver.orders.create', array_merge($this->formData(), [
            'shopOrder' => null,
            'editOrderData' => null,
            'editLocalRef' => $request->query('edit_local'),
        ]));
    }

    public function store(Request $request)
    {
        $this->ensureModule();

        $data = $this->validateOrder($request);
        $user = auth()->user();

        $order = DB::transaction(function () use ($data, $user) {
            $customerId = $this->resolveCustomerId($data);

            $order = ShopOrder::create([
                'order_no'      => ShopOrder::generateOrderNo($user->tenant_id),
                'customer_id'   => $customerId,
                'driver_id'     => $user->id,
                'source'        => 'driver',
                'status'        => ShopOrder::STATUS_PENDING,
                'notes'         => $data['notes'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'created_by'    => $user->id,
            ]);

            $this->syncItems($order, $data['items']);
            $order->recalculateTotal();

            return $order;
        });

        $message = "Order {$order->order_no} bhej diya gaya — admin ko mil gaya hai.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order'   => $this->orderPayload($order->load(['customer', 'items'])),
                'redirect' => route('driver.orders'),
            ]);
        }

        return redirect()->route('driver.orders')->with('success', $message);
    }

    // ── Detail ───────────────────────────────────────────────────

    public function show(ShopOrder $shopOrder)
    {
        $this->ensureModule();
        $this->ensureOwn($shopOrder);

        $shopOrder->load(['customer', 'items.product', 'convertedSale']);

        $customerBaqaya = (float) $shopOrder->customer->sales()->sum('due_amount');

        $orderJs = [
            'id' => $shopOrder->id,
            'client_ref' => $shopOrder->client_ref,
            'status' => $shopOrder->status,
        ];

        return view('driver.orders.show', compact('shopOrder', 'customerBaqaya', 'orderJs'));
    }

    // ── Edit (sirf pending) ──────────────────────────────────────

    public function edit(ShopOrder $shopOrder)
    {
        $this->ensureModule();
        $this->ensureOwn($shopOrder);

        if ($shopOrder->status !== ShopOrder::STATUS_PENDING) {
            return redirect()->route('driver.orders.show', $shopOrder)
                ->with('error', 'Admin ne order confirm kar diya hai — tabdeeli nahi ho saki.');
        }

        $shopOrder->load('items');

        return view('driver.orders.create', array_merge($this->formData(), [
            'shopOrder' => $shopOrder,
            'editOrderData' => [
                'id' => $shopOrder->id,
                'order_no' => $shopOrder->order_no,
                'client_ref' => $shopOrder->client_ref,
                'customer_id' => $shopOrder->customer_id,
                'notes' => $shopOrder->notes ?? '',
                'delivery_date' => $shopOrder->delivery_date?->toDateString(),
                'items' => $shopOrder->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'qty' => (float) $i->qty,
                    'price' => (float) $i->price,
                ])->values()->all(),
            ],
            'editLocalRef' => null,
        ]));
    }

    public function update(Request $request, ShopOrder $shopOrder)
    {
        $this->ensureModule();
        $this->ensureOwn($shopOrder);

        if ($shopOrder->status !== ShopOrder::STATUS_PENDING) {
            $message = 'Admin ne order confirm kar diya hai — tabdeeli nahi ho saki.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $data = $this->validateOrder($request);

        DB::transaction(function () use ($shopOrder, $data) {
            $shopOrder->update([
                'customer_id'   => $this->resolveCustomerId($data),
                'notes'         => $data['notes'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
            ]);

            $this->syncItems($shopOrder, $data['items']);
            $shopOrder->recalculateTotal();
        });

        $message = "Order {$shopOrder->order_no} update ho gaya hai.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order'   => $this->orderPayload($shopOrder->fresh()->load(['customer', 'items'])),
                'redirect' => route('driver.orders'),
            ]);
        }

        return redirect()->route('driver.orders.show', $shopOrder)->with('success', $message);
    }

    // ── Cancel (sirf pending) ────────────────────────────────────

    public function cancel(Request $request, ShopOrder $shopOrder)
    {
        $this->ensureModule();
        $this->ensureOwn($shopOrder);

        if ($shopOrder->status !== ShopOrder::STATUS_PENDING) {
            $message = 'Admin ne order confirm kar diya hai — cancel nahi ho saka.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $shopOrder->update([
            'status'           => ShopOrder::STATUS_CANCELLED,
            'cancelled_at'     => now(),
            'cancelled_reason' => trim((string) $request->input('cancelled_reason')) ?: 'Driver ne cancel kiya',
        ]);

        $message = "Order {$shopOrder->order_no} cancel ho gaya hai.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order'   => $this->orderPayload($shopOrder->fresh()->load(['customer', 'items'])),
                'redirect' => route('driver.orders'),
            ]);
        }

        return redirect()->route('driver.orders')->with('success', $message);
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function ensureModule(): void
    {
        $tenant = auth()->user()?->tenant;
        if ($tenant && !$tenant->hasModule('shop_orders')) {
            if (request()->expectsJson()) {
                abort(403, 'Shop Orders module band hai — admin se rabta karein.');
            }
            abort(redirect()->route('driver.dashboard')
                ->with('error', 'Shop Orders module band hai — admin se rabta karein.'));
        }
    }

    private function ensureOwn(ShopOrder $order): void
    {
        if ((int) $order->driver_id !== (int) auth()->id()) {
            abort(404);
        }
    }

    private function validateOrder(Request $request): array
    {
        $tenantId = auth()->user()->tenant_id;

        // Khali rows (qty 0 / product nahi) pehle nikal dein.
        $items = collect($request->input('items', []))
            ->filter(fn ($row) => !empty($row['product_id']) && (float) ($row['qty'] ?? 0) > 0)
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        return $request->validate([
            'customer_id'        => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'new_shop_name'      => ['nullable', 'required_without:customer_id', 'string', 'max:150'],
            'new_shop_phone'     => ['nullable', 'string', 'max:30'],
            'delivery_date'      => 'nullable|date',
            'notes'              => 'nullable|string|max:1000',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.qty'        => 'required|numeric|min:0.01',
            'items.*.price'      => 'nullable|numeric|min:0',
        ], [
            'new_shop_name.required_without' => 'Shop chunna ya nayi shop ka naam likhna zaroori hai.',
            'items.required'                 => 'Kam az kam aik product order mein hona chahiye.',
            'items.min'                      => 'Kam az kam aik product order mein hona chahiye.',
            'items.*.qty.min'                => 'Quantity 0 se zyada honi chahiye.',
            'items.*.price.min'              => 'Price 0 se kam nahi ho sakti.',
        ]);
    }

    /** Chuni hui shop ya "+ Nayi Shop" se customer banayein (phone par dedupe). */
    private function resolveCustomerId(array $data): int
    {
        if (!empty($data['customer_id'])) {
            return (int) $data['customer_id'];
        }

        $phone = trim((string) ($data['new_shop_phone'] ?? '')) ?: null;

        if ($phone) {
            $existing = Customer::where('phone', $phone)->first();
            if ($existing) {
                return $existing->id;
            }
        }

        $customer = Customer::create([
            'name'      => trim((string) $data['new_shop_name']),
            'phone'     => $phone,
            'type'      => 'retail',
            'is_active' => true,
        ]);

        return $customer->id;
    }

    private function syncItems(ShopOrder $order, array $items): void
    {
        $order->items()->delete();

        foreach ($items as $row) {
            $product = Product::findOrFail($row['product_id']);
            $qty     = round((float) $row['qty'], 2);
            // Driver ka bataya rate; price na bheja ho to retail price.
            $price   = isset($row['price']) && $row['price'] !== null && $row['price'] !== ''
                ? round((float) $row['price'], 2)
                : round((float) $product->retailPrice(), 2);

            $order->items()->create([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'qty'          => $qty,
                'price'        => $price,
                'total'        => round($qty * $price, 2),
            ]);
        }
    }

    private function formData(): array
    {
        $shops = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'phone', 'area'])
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'phone' => $c->phone ?? '',
                'area'  => $c->area ?? '',
                'due'   => max(0, (float) ($c->sales_sum_due_amount ?? 0)),
            ])->values();

        $products = Product::with('prices')->where('is_active', true)->orderBy('name')->limit(1000)->get()
            ->map(fn (Product $p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'sku'   => $p->sku,
                'price' => (float) $p->retailPrice(),
                'unit'  => $p->displayUnit(),
            ])->values();

        return compact('shops', 'products');
    }

    public function orderPayload(ShopOrder $order): array
    {
        return [
            'id'            => $order->id,
            'order_no'      => $order->order_no,
            'client_ref'    => $order->client_ref,
            'customer_id'   => $order->customer_id,
            'shop_name'     => $order->customer?->name ?? '',
            'status'        => $order->status,
            'status_label'  => $order->statusLabel(),
            'total'         => (float) $order->total,
            'items_count'   => $order->itemsCount(),
            'pieces'        => $order->totalPieces(),
            'notes'         => $order->notes ?? '',
            'delivery_date' => $order->delivery_date?->toDateString(),
            'created_at'    => $order->created_at?->toIso8601String(),
            'sale_invoice'  => $order->convertedSale?->invoice_no,
            'items'         => $order->items->map(fn ($i) => [
                'product_id'   => $i->product_id,
                'product_name' => $i->product_name,
                'qty'          => (float) $i->qty,
                'price'        => (float) $i->price,
                'total'        => (float) $i->total,
            ])->values(),
        ];
    }
}
