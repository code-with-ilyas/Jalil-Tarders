<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Sale;
use App\Models\ShopOrder;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopOrdersTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Customer $shop;
    private Location $location;
    private Product $productA;
    private Product $productB;
    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin  = $this->makeTenantUser($this->tenant);
        $this->driver = $this->makeTenantUser($this->tenant, 'Driver');

        $this->shop = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Al-Madina General Store',
            'phone'     => '03001234567',
            'area'      => 'Main Bazaar',
            'type'      => 'retail',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        $this->productA = $this->makeProduct('Coca-Cola 1.5L', 'CC-1', 180);
        $this->productB = $this->makeProduct('Lays Masala 34g', 'LY-1', 50);

        Stock::create([
            'tenant_id'   => $this->tenant->id,
            'location_id' => $this->location->id,
            'product_id'  => $this->productA->id,
            'quantity'    => 100,
        ]);
        Stock::create([
            'tenant_id'   => $this->tenant->id,
            'location_id' => $this->location->id,
            'product_id'  => $this->productB->id,
            'quantity'    => 20,
        ]);
    }

    private function makeProduct(string $name, string $sku, float $retail): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => $sku,
            'unit'           => 'pcs',
            'wholesale_unit' => 'box',
            'category'       => 'General',
            'is_active'      => true,
        ]);
        ProductPrice::create(['product_id' => $product->id, 'type' => 'retail', 'price' => $retail]);
        ProductPrice::create(['product_id' => $product->id, 'type' => 'wholesale', 'price' => $retail - 10]);

        return $product;
    }

    private function createOrder(array $overrides = []): ShopOrder
    {
        $payload = array_merge([
            'customer_id' => $this->shop->id,
            'driver_id'   => $this->driver->id,
            'items'       => [
                ['product_id' => $this->productA->id, 'qty' => 12, 'price' => 180],
                ['product_id' => $this->productB->id, 'qty' => 10, 'price' => 50],
            ],
        ], $overrides);

        $this->actingAs($this->admin)
            ->post(route('shop-orders.store'), $payload)
            ->assertRedirect();

        return ShopOrder::latest('id')->firstOrFail();
    }

    // ── Create / order number / totals ───────────────────────────

    public function test_office_order_create_with_items_and_total(): void
    {
        $order = $this->createOrder();

        $this->assertSame('ORD-0001', $order->order_no);
        $this->assertSame(ShopOrder::STATUS_PENDING, $order->status);
        $this->assertSame('office', $order->source);
        $this->assertEqualsWithDelta(2660, (float) $order->total, 0.01); // 12*180 + 10*50
        $this->assertCount(2, $order->items);
        $this->assertSame('Coca-Cola 1.5L', $order->items->first()->product_name);
        $this->assertSame($this->driver->id, $order->driver_id);
    }

    public function test_order_number_sequence_is_per_tenant(): void
    {
        $first  = $this->createOrder();
        $second = $this->createOrder();

        $this->assertSame('ORD-0001', $first->order_no);
        $this->assertSame('ORD-0002', $second->order_no);

        // Doosra tenant apni sequence ORD-0001 se shuru karta hai
        $tenant2 = $this->makeTenant('tenant-two');
        $admin2  = $this->makeTenantUser($tenant2);
        $shop2   = Customer::create([
            'tenant_id' => $tenant2->id, 'name' => 'Doosri Shop', 'type' => 'retail', 'is_active' => true,
        ]);
        $product2 = Product::create([
            'tenant_id' => $tenant2->id, 'name' => 'P2', 'sku' => 'P2', 'unit' => 'pcs',
            'wholesale_unit' => 'box', 'category' => 'General', 'is_active' => true,
        ]);

        $this->actingAs($admin2)->post(route('shop-orders.store'), [
            'customer_id' => $shop2->id,
            'items'       => [['product_id' => $product2->id, 'qty' => 1, 'price' => 100]],
        ])->assertRedirect();

        $this->assertSame('ORD-0001', ShopOrder::withoutGlobalScope('tenant')->where('tenant_id', $tenant2->id)->first()->order_no);
    }

    public function test_create_validation_requires_customer_and_items(): void
    {
        $this->actingAs($this->admin)
            ->post(route('shop-orders.store'), ['items' => []])
            ->assertSessionHasErrors(['customer_id', 'items']);

        $this->actingAs($this->admin)
            ->post(route('shop-orders.store'), [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 0, 'price' => 100]],
            ])
            ->assertSessionHasErrors('items.0.qty');
    }

    // ── Edit ─────────────────────────────────────────────────────

    public function test_edit_replaces_items_and_recalculates_total(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->admin)
            ->put(route('shop-orders.update', $order), [
                'customer_id' => $this->shop->id,
                'items'       => [
                    ['product_id' => $this->productB->id, 'qty' => 4, 'price' => 60],
                ],
            ])
            ->assertRedirect(route('shop-orders.show', $order));

        $order->refresh();
        $this->assertCount(1, $order->items);
        $this->assertEqualsWithDelta(240, (float) $order->total, 0.01);
    }

    public function test_edit_blocked_after_conversion(): void
    {
        $order = $this->createOrder();
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order));
        $this->actingAs($this->admin)->post(route('shop-orders.convert', $order), [
            'location_id' => $this->location->id, 'paid_amount' => 0,
        ]);

        $this->actingAs($this->admin)
            ->put(route('shop-orders.update', $order), [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 1]],
            ])
            ->assertSessionHas('error');

        $this->assertEqualsWithDelta(2660, (float) $order->fresh()->total, 0.01);
    }

    // ── Status flow ──────────────────────────────────────────────

    public function test_status_flow_pending_confirmed_dispatched_delivered(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order))->assertSessionHas('success');
        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_CONFIRMED, $order->status);
        $this->assertNotNull($order->confirmed_at);

        $this->actingAs($this->admin)->post(route('shop-orders.dispatch', $order))->assertSessionHas('success');
        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_DISPATCHED, $order->status);
        $this->assertNotNull($order->dispatched_at);

        $this->actingAs($this->admin)->post(route('shop-orders.deliver', $order))->assertSessionHas('success');
        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_DELIVERED, $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_invalid_status_transitions_are_blocked(): void
    {
        $order = $this->createOrder();

        // Pending se seedha dispatch/deliver nahi ho sakta
        $this->actingAs($this->admin)->post(route('shop-orders.dispatch', $order))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('shop-orders.deliver', $order))->assertSessionHas('error');
        $this->assertSame(ShopOrder::STATUS_PENDING, $order->fresh()->status);

        // Confirm ke baad dobara confirm nahi
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order));
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order))->assertSessionHas('error');
        $this->assertSame(ShopOrder::STATUS_CONFIRMED, $order->fresh()->status);
    }

    public function test_cancel_requires_reason_and_works_from_pending(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->admin)
            ->post(route('shop-orders.cancel', $order), [])
            ->assertSessionHasErrors('cancelled_reason');

        $this->actingAs($this->admin)
            ->post(route('shop-orders.cancel', $order), ['cancelled_reason' => 'Shop ne mana kar diya'])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_CANCELLED, $order->status);
        $this->assertSame('Shop ne mana kar diya', $order->cancelled_reason);
        $this->assertNotNull($order->cancelled_at);
    }

    // ── Convert to sale ──────────────────────────────────────────

    public function test_convert_to_sale_deducts_stock_and_adds_baqaya(): void
    {
        $order = $this->createOrder();
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order));

        $stockBefore = (float) Stock::where('product_id', $this->productA->id)->value('quantity');

        $this->actingAs($this->admin)
            ->post(route('shop-orders.convert', $order), [
                'location_id'    => $this->location->id,
                'paid_amount'    => 660,
                'payment_method' => 'cash',
            ])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->converted_sale_id);

        $sale = Sale::findOrFail($order->converted_sale_id);
        $this->assertEqualsWithDelta(2660, (float) $sale->total_amount, 0.01);
        $this->assertEqualsWithDelta(660, (float) $sale->paid_amount, 0.01);
        $this->assertEqualsWithDelta(2000, (float) $sale->due_amount, 0.01);

        $stockAfter = (float) Stock::where('product_id', $this->productA->id)->value('quantity');
        $this->assertEqualsWithDelta($stockBefore - 12, $stockAfter, 0.01);

        // Baqaya = tamam sales ke due ka jama
        $this->assertEqualsWithDelta(2000, (float) $this->shop->sales()->sum('due_amount'), 0.01);

        // Status wahi rehta hai (confirmed)
        $this->assertSame(ShopOrder::STATUS_CONFIRMED, $order->status);
    }

    public function test_double_convert_is_blocked(): void
    {
        $order = $this->createOrder();
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order));
        $this->actingAs($this->admin)->post(route('shop-orders.convert', $order), [
            'location_id' => $this->location->id, 'paid_amount' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('shop-orders.convert', $order), [
                'location_id' => $this->location->id, 'paid_amount' => 0,
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Sale::count());
    }

    public function test_convert_blocked_on_short_stock_without_creating_sale(): void
    {
        // ProductB ka stock sirf 20 hai, order 50 mangta hai
        $order = $this->createOrder([
            'items' => [['product_id' => $this->productB->id, 'qty' => 50, 'price' => 50]],
        ]);
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $order));

        $this->actingAs($this->admin)
            ->post(route('shop-orders.convert', $order), [
                'location_id' => $this->location->id, 'paid_amount' => 0,
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Sale::count());
        $this->assertNull($order->fresh()->converted_sale_id);
        $this->assertEqualsWithDelta(20, (float) Stock::where('product_id', $this->productB->id)->value('quantity'), 0.01);
    }

    public function test_convert_blocked_when_order_not_confirmed(): void
    {
        $order = $this->createOrder(); // pending

        $this->actingAs($this->admin)
            ->post(route('shop-orders.convert', $order), [
                'location_id' => $this->location->id, 'paid_amount' => 0,
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Sale::count());
    }

    // ── Delete ───────────────────────────────────────────────────

    public function test_delete_only_pending_or_cancelled(): void
    {
        $pending = $this->createOrder();
        $this->actingAs($this->admin)
            ->delete(route('shop-orders.destroy', $pending))
            ->assertRedirect(route('shop-orders.index'));
        $this->assertNull(ShopOrder::find($pending->id));

        $confirmed = $this->createOrder();
        $this->actingAs($this->admin)->post(route('shop-orders.confirm', $confirmed));
        $this->actingAs($this->admin)
            ->delete(route('shop-orders.destroy', $confirmed))
            ->assertSessionHas('error');
        $this->assertNotNull(ShopOrder::find($confirmed->id));

        // Cancel karke delete ho sakta hai
        $this->actingAs($this->admin)->post(route('shop-orders.cancel', $confirmed), ['cancelled_reason' => 'test']);
        $this->actingAs($this->admin)->delete(route('shop-orders.destroy', $confirmed));
        $this->assertNull(ShopOrder::find($confirmed->id));
    }

    // ── Live endpoint ────────────────────────────────────────────

    public function test_live_endpoint_returns_pending_count_and_new_orders(): void
    {
        $first = $this->createOrder();

        $response = $this->actingAs($this->admin)
            ->getJson(route('shop-orders.live', ['after_id' => 0]))
            ->assertOk()
            ->assertJsonStructure(['pending_count', 'latest_id', 'new_orders']);

        $this->assertSame(1, $response->json('pending_count'));
        $this->assertSame($first->id, $response->json('latest_id'));
        $this->assertCount(1, $response->json('new_orders'));
        $this->assertSame('ORD-0001', $response->json('new_orders.0.order_no'));

        // after_id ke baad koi naya order nahi
        $response2 = $this->actingAs($this->admin)
            ->getJson(route('shop-orders.live', ['after_id' => $first->id]))
            ->assertOk();
        $this->assertCount(0, $response2->json('new_orders'));
    }

    // ── Board / pages ────────────────────────────────────────────

    public function test_board_and_detail_pages_load(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->admin)->get(route('shop-orders.index'))
            ->assertOk()
            ->assertSee('Shop Orders — Live Board')
            ->assertSee('ORD-0001');

        $this->actingAs($this->admin)->get(route('shop-orders.show', $order))
            ->assertOk()
            ->assertSee('Al-Madina General Store')
            ->assertSee('Coca-Cola 1.5L');

        $this->actingAs($this->admin)->get(route('shop-orders.print', $order))
            ->assertOk()
            ->assertSee('ORDER SLIP');
    }

    // ── Security: tenant isolation, permissions, module ─────────

    public function test_other_tenant_cannot_view_or_edit_order(): void
    {
        $order = $this->createOrder();

        $tenant2 = $this->makeTenant('tenant-two');
        $admin2  = $this->makeTenantUser($tenant2);

        $this->actingAs($admin2)->get(route('shop-orders.show', $order))->assertNotFound();
        $this->actingAs($admin2)->post(route('shop-orders.confirm', $order))->assertNotFound();
        $this->actingAs($admin2)->delete(route('shop-orders.destroy', $order))->assertNotFound();

        // Board par doosre tenant ka order nazar nahi ata
        $this->actingAs($admin2)->get(route('shop-orders.index'))
            ->assertOk()
            ->assertDontSee('Al-Madina General Store');
    }

    public function test_user_without_permission_gets_403(): void
    {
        $order = $this->createOrder();
        $noPermUser = $this->makeTenantUser($this->tenant, 'Warehouse Manager');

        $this->actingAs($noPermUser)->get(route('shop-orders.index'))->assertForbidden();
        $this->actingAs($noPermUser)->get(route('shop-orders.show', $order))->assertForbidden();
        $this->actingAs($noPermUser)->post(route('shop-orders.store'), [
            'customer_id' => $this->shop->id,
            'items'       => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 1]],
        ])->assertForbidden();
    }

    public function test_module_disabled_blocks_routes(): void
    {
        $this->tenant->update(['enabled_modules' => ['pos', 'inventory', 'baqaya']]);

        $this->actingAs($this->admin)->get(route('shop-orders.index'))->assertForbidden();
    }
}
