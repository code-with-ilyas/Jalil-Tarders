<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ShopOrder;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverShopOrdersTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private User $driver;
    private User $driver2;
    private Customer $shop;
    private Product $productA;
    private Product $productB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        SiteSetting::setDriverOfflineEnabled(true);

        $this->tenant  = $this->makeTenant();
        $this->admin   = $this->makeTenantUser($this->tenant);
        $this->driver  = $this->makeTenantUser($this->tenant, 'Driver');
        $this->driver2 = $this->makeTenantUser($this->tenant, 'Driver');

        $this->shop = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Al-Madina General Store',
            'phone'     => '03001234567',
            'area'      => 'Main Bazaar',
            'type'      => 'retail',
            'is_active' => true,
        ]);

        $this->productA = $this->makeProduct('Coca-Cola 1.5L', 'CC-1', 180);
        $this->productB = $this->makeProduct('Lays Masala 34g', 'LY-1', 50);
    }

    private function makeProduct(string $name, string $sku, float $retail, ?Tenant $tenant = null): Product
    {
        $product = Product::create([
            'tenant_id'      => ($tenant ?? $this->tenant)->id,
            'name'           => $name,
            'sku'            => $sku,
            'unit'           => 'pcs',
            'wholesale_unit' => 'box',
            'category'       => 'General',
            'is_active'      => true,
            'cost_price'     => 100,
        ]);
        ProductPrice::create(['product_id' => $product->id, 'type' => 'retail', 'price' => $retail]);
        ProductPrice::create(['product_id' => $product->id, 'type' => 'wholesale', 'price' => $retail - 10]);

        return $product;
    }

    private function driverOrderPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->shop->id,
            'items'       => [
                ['product_id' => $this->productA->id, 'qty' => 12, 'price' => 180],
                ['product_id' => $this->productB->id, 'qty' => 10, 'price' => 50],
            ],
        ], $overrides);
    }

    private function createDriverOrder(?User $driver = null, array $overrides = []): ShopOrder
    {
        $this->actingAs($driver ?? $this->driver)
            ->post(route('driver.orders.store'), $this->driverOrderPayload($overrides))
            ->assertRedirect(route('driver.orders'));

        return ShopOrder::latest('id')->firstOrFail();
    }

    private function syncOps(User $driver, array $operations)
    {
        return $this->actingAs($driver)->postJson(route('driver.offline.sync'), [
            'operations' => $operations,
        ]);
    }

    // ── Online create ────────────────────────────────────────────

    public function test_driver_online_create_sets_source_driver_and_total(): void
    {
        $order = $this->createDriverOrder();

        $this->assertSame('ORD-0001', $order->order_no);
        $this->assertSame('driver', $order->source);
        $this->assertSame($this->driver->id, $order->driver_id);
        $this->assertSame(ShopOrder::STATUS_PENDING, $order->status);
        $this->assertEqualsWithDelta(2660, (float) $order->total, 0.01);
        $this->assertCount(2, $order->items);
    }

    public function test_driver_create_with_new_shop_creates_customer(): void
    {
        $this->actingAs($this->driver)->post(route('driver.orders.store'), [
            'new_shop_name'  => 'Bismillah Karyana',
            'new_shop_phone' => '03219876543',
            'items'          => [['product_id' => $this->productA->id, 'qty' => 5]],
        ])->assertRedirect(route('driver.orders'));

        $customer = Customer::where('name', 'Bismillah Karyana')->first();
        $this->assertNotNull($customer);
        $this->assertSame('03219876543', $customer->phone);

        $order = ShopOrder::latest('id')->firstOrFail();
        $this->assertSame($customer->id, $order->customer_id);
        // Price na bheja ho to retail price lagti hai (5 × 180)
        $this->assertEqualsWithDelta(900, (float) $order->total, 0.01);
    }

    public function test_driver_store_json_response_returns_order(): void
    {
        $response = $this->actingAs($this->driver)
            ->postJson(route('driver.orders.store'), $this->driverOrderPayload());

        $response->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('order.order_no', 'ORD-0001')
            ->assertJsonPath('order.status', 'pending');
    }

    // ── Ownership ────────────────────────────────────────────────

    public function test_driver_sees_only_own_orders(): void
    {
        $mine   = $this->createDriverOrder($this->driver);
        $others = $this->createDriverOrder($this->driver2);

        $this->actingAs($this->driver)->get(route('driver.orders'))
            ->assertOk()
            ->assertSee('data-order-id="' . $mine->id . '"', false)
            ->assertDontSee('data-order-id="' . $others->id . '"', false);

        $this->actingAs($this->driver)->get(route('driver.orders.show', $others))->assertNotFound();
        $this->actingAs($this->driver)->get(route('driver.orders.edit', $others))->assertNotFound();
        $this->actingAs($this->driver)->put(route('driver.orders.update', $others), $this->driverOrderPayload())->assertNotFound();
        $this->actingAs($this->driver)->post(route('driver.orders.cancel', $others))->assertNotFound();

        $this->assertSame(ShopOrder::STATUS_PENDING, $others->fresh()->status);
    }

    public function test_driver_can_view_own_order_pages(): void
    {
        $order = $this->createDriverOrder();

        $this->actingAs($this->driver)->get(route('driver.orders.show', $order))
            ->assertOk()->assertSee($order->order_no)->assertSee('Order ka Safar');
        $this->actingAs($this->driver)->get(route('driver.orders.create'))
            ->assertOk()->assertSee('Order Lena');
        $this->actingAs($this->driver)->get(route('driver.orders.edit', $order))
            ->assertOk()->assertSee('Order Tabdeel Karein');
        $this->actingAs($this->driver)->get(route('driver.dashboard'))
            ->assertOk()->assertSee('Shop Orders');
    }

    public function test_non_driver_cannot_access_driver_order_routes(): void
    {
        $this->actingAs($this->admin)->get(route('driver.orders'))
            ->assertRedirect(route('dashboard'));
    }

    // ── Edit / cancel rules ──────────────────────────────────────

    public function test_driver_can_edit_and_cancel_own_pending_order(): void
    {
        $order = $this->createDriverOrder();

        $this->actingAs($this->driver)->put(route('driver.orders.update', $order), [
            'customer_id' => $this->shop->id,
            'items'       => [['product_id' => $this->productB->id, 'qty' => 20, 'price' => 45]],
        ])->assertRedirect(route('driver.orders.show', $order));

        $order->refresh();
        $this->assertEqualsWithDelta(900, (float) $order->total, 0.01);
        $this->assertCount(1, $order->items);

        $this->actingAs($this->driver)->post(route('driver.orders.cancel', $order))
            ->assertRedirect(route('driver.orders'));

        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_CANCELLED, $order->status);
        $this->assertSame('Driver ne cancel kiya', $order->cancelled_reason);
        $this->assertNotNull($order->cancelled_at);
    }

    public function test_driver_edit_cancel_blocked_when_confirmed(): void
    {
        $order = $this->createDriverOrder();
        $order->update(['status' => ShopOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);

        $this->actingAs($this->driver)->get(route('driver.orders.edit', $order))
            ->assertRedirect(route('driver.orders.show', $order))
            ->assertSessionHas('error');

        $this->actingAs($this->driver)->put(route('driver.orders.update', $order), [
            'customer_id' => $this->shop->id,
            'items'       => [['product_id' => $this->productB->id, 'qty' => 1, 'price' => 50]],
        ])->assertSessionHas('error');

        $this->actingAs($this->driver)->post(route('driver.orders.cancel', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_CONFIRMED, $order->status);
        $this->assertEqualsWithDelta(2660, (float) $order->total, 0.01);
    }

    // ── Offline sync: create + dedupe ────────────────────────────

    public function test_sync_shop_order_create_and_dedupe_replay(): void
    {
        $op = [
            'client_ref' => 'SOFF-TEST-1',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $this->shop->id,
                'items'       => [
                    ['product_id' => $this->productA->id, 'qty' => 12, 'price' => 175],
                    ['product_id' => $this->productB->id, 'qty' => 10],
                ],
                'delivery_date'     => '2026-12-20',
                'client_created_at' => '2026-12-18T10:30:00+05:00',
            ],
        ];

        $response = $this->syncOps($this->driver, [$op]);
        $response->assertOk()->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.order_no', 'ORD-0001');

        $order = ShopOrder::where('client_ref', 'SOFF-TEST-1')->firstOrFail();
        $this->assertSame('driver', $order->source);
        $this->assertSame($this->driver->id, $order->driver_id);
        // Driver ka rate 175 + retail default 50: 12*175 + 10*50 = 2600
        $this->assertEqualsWithDelta(2600, (float) $order->total, 0.01);
        $this->assertSame('2026-12-20', $order->delivery_date->toDateString());
        // Client ka waqt (UTC mein bheja gaya) app timezone mein sahi lagna chahiye
        $this->assertSame('10:30', $order->created_at->format('H:i'));

        // Replay: wahi client_ref dobara — duplicate, doosra order nahi
        $response = $this->syncOps($this->driver, [$op]);
        $response->assertOk()->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('results.0.order_no', 'ORD-0001');
        $this->assertSame(1, ShopOrder::count());
    }

    public function test_sync_shop_order_with_temp_customer_same_batch(): void
    {
        $response = $this->syncOps($this->driver, [
            [
                'client_ref' => 'OFFCUST-T1',
                'kind'       => 'customer',
                'payload'    => ['temp_id' => 'tmp-SOFF-T1', 'name' => 'New City Mart', 'phone' => '03009998877', 'type' => 'retail'],
            ],
            [
                'client_ref' => 'SOFF-T1',
                'kind'       => 'shop_order',
                'payload'    => [
                    'temp_customer_id' => 'tmp-SOFF-T1',
                    'items'            => [['product_id' => $this->productA->id, 'qty' => 3, 'price' => 180]],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced');

        $customer = Customer::where('name', 'New City Mart')->firstOrFail();
        $order = ShopOrder::where('client_ref', 'SOFF-T1')->firstOrFail();
        $this->assertSame($customer->id, $order->customer_id);
    }

    // ── Offline sync: update / cancel ────────────────────────────

    public function test_sync_update_applied_when_pending_rejected_when_confirmed(): void
    {
        $order = $this->createDriverOrder();

        $updateOp = [
            'client_ref' => 'SOFFU-1',
            'kind'       => 'shop_order_update',
            'payload'    => [
                'order_id' => $order->id,
                'items'    => [['product_id' => $this->productB->id, 'qty' => 30, 'price' => 50]],
                'notes'    => 'Quantity barha di',
            ],
        ];

        $this->syncOps($this->driver, [$updateOp])
            ->assertOk()->assertJsonPath('results.0.status', 'synced');

        $order->refresh();
        $this->assertEqualsWithDelta(1500, (float) $order->total, 0.01);
        $this->assertSame('Quantity barha di', $order->notes);

        // Admin confirm kar de — ab tabdeeli reject hogi
        $order->update(['status' => ShopOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
        $updateOp['client_ref'] = 'SOFFU-2';
        $updateOp['payload']['items'] = [['product_id' => $this->productB->id, 'qty' => 99, 'price' => 50]];

        $this->syncOps($this->driver, [$updateOp])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.0.message', 'Admin ne order confirm kar diya hai — tabdeeli nahi ho saki.');

        $this->assertEqualsWithDelta(1500, (float) $order->fresh()->total, 0.01);
    }

    public function test_sync_cancel_applied_when_pending_rejected_when_confirmed(): void
    {
        $order = $this->createDriverOrder();

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFFC-1',
            'kind'       => 'shop_order_cancel',
            'payload'    => ['order_id' => $order->id, 'reason' => 'Shop ne mana kar diya'],
        ]])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $order->refresh();
        $this->assertSame(ShopOrder::STATUS_CANCELLED, $order->status);
        $this->assertSame('Shop ne mana kar diya', $order->cancelled_reason);

        $order2 = $this->createDriverOrder();
        $order2->update(['status' => ShopOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFFC-2',
            'kind'       => 'shop_order_cancel',
            'payload'    => ['order_id' => $order2->id],
        ]])->assertOk()->assertJsonPath('results.0.status', 'rejected');

        $this->assertSame(ShopOrder::STATUS_CONFIRMED, $order2->fresh()->status);
    }

    public function test_sync_update_via_order_client_ref(): void
    {
        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFF-R1',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 2, 'price' => 180]],
            ],
        ]])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFFU-R1',
            'kind'       => 'shop_order_update',
            'payload'    => [
                'order_client_ref' => 'SOFF-R1',
                'items'            => [['product_id' => $this->productA->id, 'qty' => 4, 'price' => 180]],
            ],
        ]])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $order = ShopOrder::where('client_ref', 'SOFF-R1')->firstOrFail();
        $this->assertEqualsWithDelta(720, (float) $order->total, 0.01);
    }

    // ── Gates: module off / driver offline off ───────────────────

    public function test_module_off_blocks_driver_routes_and_sync_ops(): void
    {
        $this->tenant->update(['enabled_modules' => ['pos', 'inventory', 'drivers']]);
        $this->assertFalse($this->tenant->fresh()->hasModule('shop_orders'));

        $this->actingAs($this->driver)->get(route('driver.orders'))
            ->assertRedirect(route('driver.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($this->driver)->post(route('driver.orders.store'), $this->driverOrderPayload())
            ->assertRedirect(route('driver.dashboard'));

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFF-M1',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 180]],
            ],
        ]])->assertOk()
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.0.message', 'Shop Orders module band hai — admin se rabta karein.');

        $this->assertSame(0, ShopOrder::count());
    }

    public function test_driver_offline_toggle_off_rejects_sync(): void
    {
        SiteSetting::setDriverOfflineEnabled(false);

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFF-O1',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 180]],
            ],
        ]])->assertStatus(403);

        $this->assertSame(0, ShopOrder::count());
    }

    // ── Tenant isolation on sync ─────────────────────────────────

    public function test_sync_rejects_other_tenant_product_and_customer(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');
        $otherProduct = $this->makeProduct('Other Cola', 'OC-1', 100, $otherTenant);
        $otherCustomer = Customer::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other Shop',
            'type'      => 'retail',
            'is_active' => true,
        ]);

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFF-X1',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $this->shop->id,
                'items'       => [['product_id' => $otherProduct->id, 'qty' => 1, 'price' => 100]],
            ],
        ]])->assertOk()->assertJsonPath('results.0.status', 'error');

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFF-X2',
            'kind'       => 'shop_order',
            'payload'    => [
                'customer_id' => $otherCustomer->id,
                'items'       => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 180]],
            ],
        ]])->assertOk()->assertJsonPath('results.0.status', 'error');

        $this->assertSame(0, ShopOrder::count());
    }

    public function test_sync_update_rejected_for_other_drivers_order(): void
    {
        $order = $this->createDriverOrder($this->driver2);

        $this->syncOps($this->driver, [[
            'client_ref' => 'SOFFU-X1',
            'kind'       => 'shop_order_update',
            'payload'    => [
                'order_id' => $order->id,
                'items'    => [['product_id' => $this->productA->id, 'qty' => 1, 'price' => 180]],
            ],
        ]])->assertOk()->assertJsonPath('results.0.status', 'error');

        $this->assertEqualsWithDelta(2660, (float) $order->fresh()->total, 0.01);
    }

    // ── Bootstrap ────────────────────────────────────────────────

    public function test_bootstrap_contains_shop_orders_block_without_cost_price(): void
    {
        $order = $this->createDriverOrder();

        $response = $this->actingAs($this->driver)->getJson(route('driver.offline.bootstrap'));
        $response->assertOk()
            ->assertJsonPath('shop_orders_enabled', true)
            ->assertJsonPath('shop_orders.shops.0.name', 'Al-Madina General Store')
            ->assertJsonPath('shop_orders.my_orders.0.order_no', $order->order_no)
            ->assertJsonPath('shop_orders.my_orders.0.shop_name', 'Al-Madina General Store');

        $products = $response->json('shop_orders.products');
        $this->assertNotEmpty($products);
        foreach ($products as $p) {
            $this->assertArrayNotHasKey('cost_price', $p);
            $this->assertArrayHasKey('price', $p);
        }
        $this->assertStringNotContainsString('cost_price', $response->getContent());
    }

    public function test_bootstrap_shop_orders_null_when_module_off(): void
    {
        $this->tenant->update(['enabled_modules' => ['pos', 'inventory', 'drivers']]);

        $this->actingAs($this->driver)->getJson(route('driver.offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('shop_orders_enabled', false)
            ->assertJsonPath('shop_orders', null);
    }
}
