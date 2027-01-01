<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\ShopOrder;
use App\Models\Stock;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopOrderController extends Controller
{
    // ── Live Board ───────────────────────────────────────────────

    public function index(Request $request)
    {
        $status  = $request->input('status', 'all');
        $filters = [
            'q'         => trim((string) $request->input('search', $request->input('q', ''))),
            'driver_id' => $request->input('driver_id'),
            'date'      => $request->input('date', 'all'), // today|yesterday|week|all
        ];

        $query = ShopOrder::with(['customer', 'driver', 'items', 'convertedSale'])
            ->latest('id');

        if ($status !== 'all' && array_key_exists($status, ShopOrder::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        if ($filters['driver_id']) {
            $query->where('driver_id', $filters['driver_id']);
        }

        match ($filters['date']) {
            'today'     => $query->whereDate('created_at', today()),
            'yesterday' => $query->whereDate('created_at', today()->subDay()),
            'week'      => $query->where('created_at', '>=', today()->subDays(6)),
            default     => null,
        };

        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $query->where(function ($w) use ($q) {
                $w->where('order_no', 'LIKE', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'LIKE', "%{$q}%")
                        ->orWhere('phone', 'LIKE', "%{$q}%"));
            });
        }

        $orders = $query->paginate(100)->withQueryString();

        $summary = [
            'pending'      => ShopOrder::where('status', ShopOrder::STATUS_PENDING)->count(),
            'pendingAging' => ShopOrder::pendingAgingCount(),
            'confirmed'    => ShopOrder::where('status', ShopOrder::STATUS_CONFIRMED)->count(),
            'dispatched'   => ShopOrder::where('status', ShopOrder::STATUS_DISPATCHED)->count(),
            'todayValue'   => (float) ShopOrder::whereDate('created_at', today())
                ->where('status', '!=', ShopOrder::STATUS_CANCELLED)
                ->sum('total'),
        ];

        $drivers = $this->tenantDrivers();
        $latestId = (int) (ShopOrder::max('id') ?? 0);

        return view('shop-orders.index', compact('orders', 'summary', 'drivers', 'status', 'filters', 'latestId'));
    }

    /**
     * Live polling endpoint: board har 15 second mein yahan se naye
     * orders aur pending count leta hai — page refresh ki zaroorat nahi.
     */
    public function live(Request $request)
    {
        $afterId = (int) $request->input('after_id', 0);

        $newOrders = ShopOrder::with(['customer', 'driver', 'items'])
            ->where('id', '>', $afterId)
            ->latest('id')
            ->take(20)
            ->get();

        return response()->json([
            'pending_count'       => ShopOrder::where('status', ShopOrder::STATUS_PENDING)->count(),
            'pending_aging_count' => ShopOrder::pendingAgingCount(),
            'latest_id'           => (int) (ShopOrder::max('id') ?? 0),
            'new_orders'          => $newOrders->map(fn (ShopOrder $o) => $this->orderPayload($o))->values(),
        ]);
    }

    // ── Detail ───────────────────────────────────────────────────

    public function show(ShopOrder $shopOrder)
    {
        $shopOrder->load(['customer', 'driver', 'items.product', 'convertedSale', 'creator']);

        $customerBaqaya = (float) $shopOrder->customer->sales()->sum('due_amount');
        $locations = $this->activeLocations();

        return view('shop-orders.show', compact('shopOrder', 'customerBaqaya', 'locations'));
    }

    public function print(ShopOrder $shopOrder)
    {
        $shopOrder->load(['customer', 'driver', 'items', 'creator']);

        return view('shop-orders.print', compact('shopOrder'));
    }

    // ── Create / Edit (office order) ─────────────────────────────

    public function create()
    {
        return view('shop-orders.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validateOrder($request);

        $order = DB::transaction(function () use ($data) {
            $order = ShopOrder::create([
                'order_no'      => ShopOrder::generateOrderNo(auth()->user()->tenant_id),
                'customer_id'   => $data['customer_id'],
                'driver_id'     => $data['driver_id'] ?? null,
                'source'        => 'office',
                'status'        => ShopOrder::STATUS_PENDING,
                'notes'         => $data['notes'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'created_by'    => auth()->id(),
            ]);

            $this->syncItems($order, $data['items']);
            $order->recalculateTotal();

            return $order;
        });

        return redirect()
            ->route('shop-orders.show', $order)
            ->with('success', "Order {$order->order_no} ban gaya hai — Live Board par Naya order nazar ayega.");
    }

    public function edit(ShopOrder $shopOrder)
    {
        if (!$shopOrder->isEditable()) {
            return back()->with('error', $this->notEditableMessage($shopOrder));
        }

        $shopOrder->load('items');

        return view('shop-orders.edit', array_merge($this->formData(), ['shopOrder' => $shopOrder]));
    }

    public function update(Request $request, ShopOrder $shopOrder)
    {
        if (!$shopOrder->isEditable()) {
            return back()->with('error', $this->notEditableMessage($shopOrder));
        }

        $data = $this->validateOrder($request);

        DB::transaction(function () use ($shopOrder, $data) {
            $shopOrder->update([
                'customer_id'   => $data['customer_id'],
                'driver_id'     => $data['driver_id'] ?? null,
                'notes'         => $data['notes'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
            ]);

            $this->syncItems($shopOrder, $data['items']);
            $shopOrder->recalculateTotal();
        });

        return redirect()
            ->route('shop-orders.show', $shopOrder)
            ->with('success', "Order {$shopOrder->order_no} update ho gaya hai.");
    }

    public function destroy(ShopOrder $shopOrder)
    {
        if (!$shopOrder->isDeletable()) {
            return back()->with('error', 'Sirf Naya (pending) ya Cancelled order delete ho sakta hai. Confirm/Dispatch/Delivered order delete nahi hota.');
        }

        $orderNo = $shopOrder->order_no;
        $shopOrder->delete();

        return redirect()
            ->route('shop-orders.index')
            ->with('success', "Order {$orderNo} delete ho gaya hai.");
    }

    // ── Status actions ───────────────────────────────────────────

    public function confirm(ShopOrder $shopOrder)
    {
        return $this->transition($shopOrder, ShopOrder::STATUS_CONFIRMED, 'confirmed_at',
            "Order {$shopOrder->order_no} confirm ho gaya hai. Ab is se Sale bana sakte hain ya Dispatch kar sakte hain.");
    }

    public function dispatch(ShopOrder $shopOrder)
    {
        return $this->transition($shopOrder, ShopOrder::STATUS_DISPATCHED, 'dispatched_at',
            "Order {$shopOrder->order_no} dispatch ho gaya hai — maal raste mein hai.");
    }

    public function deliver(ShopOrder $shopOrder)
    {
        return $this->transition($shopOrder, ShopOrder::STATUS_DELIVERED, 'delivered_at',
            "Order {$shopOrder->order_no} delivered mark ho gaya hai.");
    }

    public function cancel(Request $request, ShopOrder $shopOrder)
    {
        $request->validate([
            'cancelled_reason' => 'required|string|max:255',
        ], [
            'cancelled_reason.required' => 'Cancel ki wajah likhna zaroori hai.',
        ]);

        if (!$shopOrder->canTransitionTo(ShopOrder::STATUS_CANCELLED)) {
            return back()->with('error', $this->invalidTransitionMessage($shopOrder, ShopOrder::STATUS_CANCELLED));
        }

        $shopOrder->update([
            'status'           => ShopOrder::STATUS_CANCELLED,
            'cancelled_at'     => now(),
            'cancelled_reason' => $request->cancelled_reason,
        ]);

        return back()->with('success', "Order {$shopOrder->order_no} cancel ho gaya hai.");
    }

    private function transition(ShopOrder $order, string $next, string $timestampColumn, string $successMessage)
    {
        if (!$order->canTransitionTo($next)) {
            return back()->with('error', $this->invalidTransitionMessage($order, $next));
        }

        $order->update([
            'status'           => $next,
            $timestampColumn   => now(),
        ]);

        return back()->with('success', $successMessage);
    }

    // ── Convert to Sale ──────────────────────────────────────────

    public function convertToSale(Request $request, ShopOrder $shopOrder)
    {
        if ($shopOrder->isConverted()) {
            return back()->with('error', "Is order ki sale pehle hi ban chuki hai ({$shopOrder->convertedSale?->invoice_no}). Dobara sale nahi ban sakti.");
        }

        if (!$shopOrder->canConvertToSale()) {
            return back()->with('error', 'Sale sirf Confirm ya Dispatch order se banti hai. Pehle order confirm karein.');
        }

        $tenantId = auth()->user()->tenant_id;

        $request->validate([
            'location_id'    => ['required', Rule::exists('locations', 'id')->where('tenant_id', $tenantId)],
            'paid_amount'    => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,bank,other',
        ], [
            'location_id.required' => 'Sale ke liye godam/location chunna zaroori hai.',
        ]);

        $shopOrder->load('items');
        $locationId = (int) $request->location_id;

        // Product delete ho chuka ho to sale nahi ban sakti — pehle bata dein.
        $missingProduct = $shopOrder->items->first(fn ($i) => $i->product_id === null);
        if ($missingProduct) {
            return back()->with('error', "\"{$missingProduct->product_name}\" product system mein nahi raha (delete ho chuka hai) — is order ki sale nahi ban sakti. Order edit karke woh item hatayein.");
        }

        // Stock check: har product ki kul qty godam ke available stock se zyada na ho.
        $needed = $shopOrder->items->groupBy('product_id')->map(fn ($rows) => $rows->sum('qty'));
        $short = [];
        foreach ($needed as $productId => $qty) {
            $stock = Stock::where('location_id', $locationId)
                ->where('product_id', $productId)
                ->first();
            $available = $stock
                ? max(0.0, round((float) $stock->quantity - (float) $stock->reserved_quantity, 2))
                : 0.0;
            if ((float) $qty > $available + 0.004) {
                $name = $shopOrder->items->firstWhere('product_id', $productId)?->product_name ?? ('#' . $productId);
                $short[] = "{$name} (chahiye {$qty}, godam mein {$available})";
            }
        }

        if ($short) {
            return back()->with('error', 'Godam mein stock kam hai — sale nahi bani. Kam items: ' . implode('; ', $short) . '. Stock pura karke ya doosra godam chun kar dobara koshish karein.');
        }

        $paidAmount = (float) ($request->paid_amount ?? 0);
        $notes = "Shop Order {$shopOrder->order_no} se bani sale.";
        if ($paidAmount > 0 && $request->filled('payment_method')) {
            $notes .= ' Payment method: ' . $request->payment_method . '.';
        }

        $sale = DB::transaction(function () use ($shopOrder, $locationId, $paidAmount, $notes) {
            $result = app(SaleService::class)->createSale([
                'customer_id' => $shopOrder->customer_id,
                'location_id' => $locationId,
                'type'        => 'retail',
                'paid_amount' => $paidAmount,
                'discount'    => 0,
                'notes'       => $notes,
                'items'       => $shopOrder->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'quantity'   => (float) $i->qty,
                    'unit_price' => (float) $i->price,
                ])->values()->all(),
            ], auth()->user());

            $shopOrder->update(['converted_sale_id' => $result['sale']->id]);

            return $result['sale'];
        });

        return redirect()
            ->route('shop-orders.show', $shopOrder)
            ->with('success', "Sale ban gayi hai — Invoice {$sale->invoice_no}. Stock kat gaya hai aur baqaya customer ke khate mein lag gaya hai.")
            ->with('converted_sale_id', $sale->id);
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function validateOrder(Request $request): array
    {
        $tenantId = auth()->user()->tenant_id;

        // Khali rows (product nahi chuna) pehle nikal dein.
        $items = collect($request->input('items', []))
            ->filter(fn ($row) => !empty($row['product_id']))
            ->values()
            ->all();
        $request->merge(['items' => $items]);

        $data = $request->validate([
            'customer_id'        => ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'driver_id'          => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'delivery_date'      => 'nullable|date',
            'notes'              => 'nullable|string|max:1000',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.qty'        => 'required|numeric|min:0.01',
            'items.*.price'      => 'required|numeric|min:0',
        ], [
            'customer_id.required' => 'Shop (customer) chunna zaroori hai.',
            'items.required'       => 'Kam az kam aik product order mein hona chahiye.',
            'items.min'            => 'Kam az kam aik product order mein hona chahiye.',
            'items.*.qty.min'      => 'Quantity 0 se zyada honi chahiye.',
            'items.*.price.min'    => 'Price 0 se kam nahi ho sakti.',
        ]);

        if (!empty($data['driver_id'])) {
            $isDriver = User::where('id', $data['driver_id'])
                ->where('tenant_id', $tenantId)
                ->role('Driver')
                ->exists();
            if (!$isDriver) {
                throw ValidationException::withMessages([
                    'driver_id' => 'Chuna gaya user is shop ka driver nahi hai.',
                ]);
            }
        }

        return $data;
    }

    private function syncItems(ShopOrder $order, array $items): void
    {
        $order->items()->delete();

        foreach ($items as $row) {
            $product = Product::findOrFail($row['product_id']);
            $qty     = round((float) $row['qty'], 2);
            $price   = round((float) $row['price'], 2);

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
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'area']);
        $products  = Product::with('prices')->where('is_active', true)->orderBy('name')->get()
            ->map(fn (Product $p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'sku'   => $p->sku,
                'price' => (float) $p->retailPrice(),
                'unit'  => $p->displayUnit(),
            ]);
        $drivers = $this->tenantDrivers();

        return compact('customers', 'products', 'drivers');
    }

    private function tenantDrivers()
    {
        $auth = auth()->user();

        return User::role('Driver')
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function activeLocations()
    {
        return Location::where('is_active', true)
            ->orderByRaw("CASE WHEN type = 'warehouse' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
    }

    private function orderPayload(ShopOrder $order): array
    {
        $next = ShopOrder::NEXT_ACTIONS[$order->status] ?? null;
        $nextAction = null;
        if ($next && auth()->user()?->can('edit shop orders')) {
            $nextStatus = array_key_first($next);
            $routeName = [
                ShopOrder::STATUS_CONFIRMED  => 'shop-orders.confirm',
                ShopOrder::STATUS_DISPATCHED => 'shop-orders.dispatch',
                ShopOrder::STATUS_DELIVERED  => 'shop-orders.deliver',
            ][$nextStatus] ?? null;
            if ($routeName) {
                $nextAction = ['label' => $next[$nextStatus], 'url' => route($routeName, $order)];
            }
        }

        return [
            'id'           => $order->id,
            'order_no'     => $order->order_no,
            'source'       => $order->source,
            'source_label' => $order->sourceLabel(),
            'customer'     => $order->customer?->name,
            'area'         => $order->customer?->area,
            'driver'       => $order->driver?->name,
            'items_count'  => $order->itemsCount(),
            'pieces'       => $order->totalPieces(),
            'total'        => (float) $order->total,
            'status'       => $order->status,
            'status_label' => $order->statusLabel(),
            'badge_class'  => $order->statusBadgeClass(),
            'aging_badge'  => $order->agingBadge(),
            'created_human' => $order->created_at?->diffForHumans(),
            'show_url'     => route('shop-orders.show', $order),
            'next_action'  => $nextAction,
        ];
    }

    private function notEditableMessage(ShopOrder $order): string
    {
        if ($order->isConverted()) {
            return "Is order ki sale ban chuki hai ({$order->convertedSale?->invoice_no}) — ab order edit nahi ho sakta.";
        }

        return "Order {$order->statusLabel()} hai — edit sirf Naya ya Confirm order ka hota hai.";
    }

    private function invalidTransitionMessage(ShopOrder $order, string $next): string
    {
        $nextLabel = ShopOrder::STATUS_LABELS[$next] ?? $next;

        if ($order->isConverted() && $next === ShopOrder::STATUS_CANCELLED) {
            return "Is order ki sale ban chuki hai ({$order->convertedSale?->invoice_no}) — sale wala order cancel nahi hota.";
        }

        return "Order abhi \"{$order->statusLabel()}\" hai — yahan se seedha \"{$nextLabel}\" nahi ho sakta. Sahi silsila: Naya → Confirm → Dispatch → Delivered.";
    }
}
