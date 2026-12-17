<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Location;
use App\Models\OfflineSyncReview;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Main-system Offline Phase 3 backend tests.
 *
 * Scope: master data offline (Products incl. price/cost, Categories,
 * Units, Warehouses, Locations, Vehicles) with version-check conflicts,
 * offline user create with temporary password, dashboard + reports
 * snapshot blocks.
 *
 * Policies under test:
 *  - Create ops client_ref + natural key (SKU/plate/code/name) se dedupe
 *    hote hain; temp ids usi batch ki sales/assignments mein chalte hain.
 *  - Update ops base_updated_at se version check karte hain: match par
 *    apply, stale par master_conflict review (server value mehfooz).
 *  - Conflict resolve: "offline wali lagao" client values lagata hai,
 *    dismiss server values rehne deta hai. Synced sales ke bill prices
 *    kabhi retro-change nahi hote.
 *  - Offline user ko server temporary password deta hai +
 *    must_change_password; password kabhi client se nahi aata.
 */
class MainOfflinePhase3Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $warehouseLocation;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin  = $this->makeTenantUser($this->tenant);

        $this->warehouseLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        $this->product = $this->makeProduct('Test Product', 100, 55);
        $this->setStock($this->product, $this->warehouseLocation, 20);

        $this->enableOffline();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function makeProduct(string $name, float $retail, ?float $cost = null, ?string $sku = null): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => $sku ?? 'SKU-' . uniqid(),
            'unit'           => 'pcs',
            'wholesale_unit' => 'carton',
            'cost_price'     => $cost,
            'is_active'      => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => $retail]);
        $product->prices()->create(['type' => 'wholesale', 'price' => $retail]);

        return $product;
    }

    private function setStock(Product $product, Location $location, float $qty): Stock
    {
        return Stock::updateOrCreate(
            ['location_id' => $location->id, 'product_id' => $product->id],
            ['tenant_id' => $product->tenant_id, 'quantity' => $qty, 'reserved_quantity' => 0]
        );
    }

    private function enableOffline(bool $global = true, bool $tenantModule = true): void
    {
        SiteSetting::setMainOfflineEnabled($global);

        $modules = Tenant::defaultModules();
        if ($tenantModule) {
            $modules[] = 'offline';
        }
        $this->tenant->update(['enabled_modules' => $modules]);
        $this->tenant->refresh();
    }

    private function sync(array $ops, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)
            ->postJson(route('offline.sync'), ['ops' => $ops]);
    }

    private function op(string $kind, string $clientRef, array $payload): array
    {
        return [
            'kind'              => $kind,
            'client_ref'        => $clientRef,
            'client_created_at' => now()->subDay()->toIso8601String(),
            'payload'           => $payload,
        ];
    }

    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name'            => 'Offline Product',
            'sku'             => 'OFF-' . uniqid(),
            'unit'            => 'pcs',
            'wholesale_unit'  => 'carton',
            'unit_size'       => 12,
            'category'        => 'General',
            'retail_price'    => 150,
            'wholesale_price' => 130,
            'cost_price'      => 90,
        ], $overrides);
    }

    private function productUpdatePayload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'id'              => $product->id,
            'base_updated_at' => $product->fresh()->updated_at->toIso8601String(),
            'name'            => $product->name,
            'sku'             => $product->sku,
            'unit'            => $product->unit,
            'wholesale_unit'  => $product->wholesale_unit,
            'unit_size'       => $product->unit_size,
            'category'        => $product->category,
            'retail_price'    => 100,
            'wholesale_price' => 100,
            'cost_price'      => 55,
        ], $overrides);
    }

    // ── Product create + temp product in same-batch sale ─────────────────

    public function test_product_create_syncs_with_prices_and_cost(): void
    {
        $payload = $this->productPayload(['temp_id' => 'tmp_product_1']);

        $this->sync([$this->op('product_create', 'p3-prod-1', $payload)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced');

        $product = Product::where('sku', $payload['sku'])->first();
        $this->assertNotNull($product);
        $this->assertSame('p3-prod-1', $product->client_ref);
        $this->assertSame(150.0, (float) $product->retailPrice());
        $this->assertSame(130.0, (float) $product->wholesalePrice());
        $this->assertSame(90.0, (float) $product->cost_price);
    }

    public function test_temp_product_usable_by_same_batch_sale(): void
    {
        $payload = $this->productPayload(['temp_id' => 'tmp_product_2', 'retail_price' => 200]);

        $response = $this->sync([
            $this->op('product_create', 'p3-prod-2', $payload),
            $this->op('stock_adjustment', 'p3-adj-2', [
                'location_id' => $this->warehouseLocation->id,
                'product_id'  => 'tmp_product_2',
                'type'        => 'manual_in',
                'quantity'    => 10,
                'notes'       => 'Offline stock',
            ]),
            $this->op('sale', 'p3-sale-2', [
                'location_id' => $this->warehouseLocation->id,
                'type'        => 'retail',
                'paid_amount' => 400,
                'discount'    => 0,
                'items'       => [[
                    'product_id' => 'tmp_product_2',
                    'quantity'   => 2,
                    'unit_price' => 200,
                ]],
            ]),
        ])->assertOk();

        $response->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced')
            ->assertJsonPath('results.2.status', 'synced');

        $product = Product::where('sku', $payload['sku'])->firstOrFail();
        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame($product->id, $sale->items->first()->product_id);
        $this->assertSame(8.0, (float) Stock::where('product_id', $product->id)->value('quantity'));
    }

    // ── Product update: version match vs stale conflict ──────────────────

    public function test_product_price_update_applies_when_version_matches(): void
    {
        $payload = $this->productUpdatePayload($this->product, ['retail_price' => 175, 'cost_price' => 60]);

        $this->sync([$this->op('product_update', 'p3-upd-1', $payload)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced');

        $this->product->refresh();
        $this->assertSame(175.0, (float) $this->product->retailPrice());
        $this->assertSame(60.0, (float) $this->product->cost_price);
        $this->assertSame(0, OfflineSyncReview::count());
    }

    public function test_stale_version_creates_master_conflict_and_keeps_server_values(): void
    {
        // Server par kisi aur ne price 120 kar diya (snapshot purana hai)
        $this->product->prices()->updateOrCreate(['type' => 'retail'], ['price' => 120]);

        $payload = $this->productUpdatePayload($this->product, [
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'retail_price'    => 150,
        ]);

        $this->sync([$this->op('product_update', 'p3-upd-2', $payload)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'review');

        // Server value mehfooz
        $this->assertSame(120.0, (float) $this->product->fresh()->retailPrice());

        $review = OfflineSyncReview::firstOrFail();
        $this->assertSame(OfflineSyncReview::TYPE_MASTER_CONFLICT, $review->type);
        $this->assertSame($this->product->id, $review->product_id);
        $fields = $review->conflictFields();
        $this->assertArrayHasKey('retail_price', $fields);
        $this->assertSame(120.0, (float) $fields['retail_price']['server']);
        $this->assertSame(150.0, (float) $fields['retail_price']['client']);
    }

    public function test_conflict_resolve_apply_client_updates_product(): void
    {
        $this->product->prices()->updateOrCreate(['type' => 'retail'], ['price' => 120]);

        $this->sync([$this->op('product_update', 'p3-upd-3', $this->productUpdatePayload($this->product, [
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'retail_price'    => 150,
        ]))])->assertOk();

        $review = OfflineSyncReview::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review))
            ->assertSessionHas('success');

        $this->assertSame(150.0, (float) $this->product->fresh()->retailPrice());
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->fresh()->status);
    }

    public function test_conflict_dismiss_keeps_server_values(): void
    {
        $this->product->prices()->updateOrCreate(['type' => 'retail'], ['price' => 120]);

        $this->sync([$this->op('product_update', 'p3-upd-4', $this->productUpdatePayload($this->product, [
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'retail_price'    => 150,
        ]))])->assertOk();

        $review = OfflineSyncReview::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.dismiss', $review), ['note' => 'Server wali price durust hai'])
            ->assertSessionHas('success');

        $this->assertSame(120.0, (float) $this->product->fresh()->retailPrice());
        $this->assertSame(OfflineSyncReview::STATUS_DISMISSED, $review->fresh()->status);
    }

    public function test_price_conflict_never_changes_synced_sale_bill_price(): void
    {
        // Pehle sale sync ho (bill price 100)
        $this->sync([$this->op('sale', 'p3-sale-3', [
            'location_id' => $this->warehouseLocation->id,
            'type'        => 'retail',
            'paid_amount' => 200,
            'discount'    => 0,
            'items'       => [[
                'product_id' => $this->product->id,
                'quantity'   => 2,
                'unit_price' => 100,
            ]],
        ])])->assertOk();

        // Phir stale price update conflict bane aur resolve bhi ho jaye
        $this->sync([$this->op('product_update', 'p3-upd-5', $this->productUpdatePayload($this->product, [
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'retail_price'    => 999,
        ]))])->assertOk();

        $review = OfflineSyncReview::firstOrFail();
        $this->actingAs($this->admin)->post(route('offline-reviews.resolve', $review));

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame(200.0, (float) $sale->total_amount);
        $this->assertSame(100.0, (float) $sale->items->first()->unit_price);
        $this->assertSame(999.0, (float) $this->product->fresh()->retailPrice());
    }

    // ── Dedupe ────────────────────────────────────────────────────────────

    public function test_product_create_dedupes_by_client_ref_and_sku(): void
    {
        $payload = $this->productPayload(['temp_id' => 'tmp_dup_1']);

        $this->sync([$this->op('product_create', 'p3-dup-1', $payload)])->assertOk();

        // Wahi temp id dobara (retry) — duplicate
        $this->sync([$this->op('product_create', 'p3-dup-2', $payload)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        // Naya temp id, wahi SKU — natural dedupe
        $payload2 = $this->productPayload(['temp_id' => 'tmp_dup_2', 'sku' => $payload['sku']]);
        $this->sync([$this->op('product_create', 'p3-dup-3', $payload2)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, Product::where('sku', $payload['sku'])->count());
    }

    // ── Category / Warehouse / Vehicle ────────────────────────────────────

    public function test_category_create_update_and_conflict_with_product_rename(): void
    {
        $this->product->update(['category' => 'Old Cat']);

        $this->sync([$this->op('category_create', 'p3-cat-1', [
            'temp_id' => 'tmp_cat_1', 'name' => 'Old Cat', 'slug' => 'old-cat', 'description' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $category = Category::where('name', 'Old Cat')->firstOrFail();

        // Version match par rename — products.category string bhi badle
        $this->sync([$this->op('category_update', 'p3-cat-2', [
            'id' => $category->id,
            'base_updated_at' => $category->fresh()->updated_at->toIso8601String(),
            'name' => 'New Cat', 'slug' => 'new-cat', 'description' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $this->assertSame('New Cat', $category->fresh()->name);
        $this->assertSame('New Cat', $this->product->fresh()->category);

        // Stale rename — conflict
        $this->sync([$this->op('category_update', 'p3-cat-3', [
            'id' => $category->id,
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'name' => 'Stale Cat', 'slug' => 'stale-cat', 'description' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'review');

        $this->assertSame('New Cat', $category->fresh()->name);
        $review = OfflineSyncReview::firstOrFail();
        $this->assertNull($review->product_id);
        $this->assertSame('category', $review->conflictPayload()['entity']);
    }

    public function test_warehouse_create_makes_location_and_update_renames_it(): void
    {
        $this->sync([$this->op('warehouse_create', 'p3-wh-1', [
            'temp_id' => 'tmp_wh_1', 'temp_location_id' => 'tmp_wh_loc_1',
            'name' => 'Second Warehouse', 'address' => 'Road 1', 'phone' => '0300', 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $warehouse = Warehouse::where('name', 'Second Warehouse')->firstOrFail();
        $location = Location::where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame('Second Warehouse', $location->name);

        $this->sync([$this->op('warehouse_update', 'p3-wh-2', [
            'id' => $warehouse->id,
            'base_updated_at' => $warehouse->fresh()->updated_at->toIso8601String(),
            'name' => 'Renamed Warehouse', 'address' => 'Road 2', 'phone' => '0300', 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $this->assertSame('Renamed Warehouse', $warehouse->fresh()->name);
        $this->assertSame('Renamed Warehouse', $location->fresh()->name);
    }

    public function test_vehicle_create_update_conflict_and_plate_dedupe(): void
    {
        $this->sync([$this->op('vehicle_create', 'p3-veh-1', [
            'temp_id' => 'tmp_veh_1', 'temp_location_id' => 'tmp_veh_loc_1',
            'name' => 'Truck 9', 'plate_number' => 'XYZ-999',
            'driver_id' => null, 'driver_name' => null, 'driver_phone' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $vehicle = Vehicle::where('plate_number', 'XYZ-999')->firstOrFail();
        $this->assertNotNull($vehicle->location_id);
        $this->assertSame('Truck 9 (XYZ-999)', $vehicle->location->name);

        // Wahi plate dobara — duplicate
        $this->sync([$this->op('vehicle_create', 'p3-veh-2', [
            'temp_id' => 'tmp_veh_2',
            'name' => 'Truck 9 Copy', 'plate_number' => 'xyz-999',
            'driver_id' => null, 'driver_name' => null, 'driver_phone' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'duplicate');

        // Stale update — conflict, server mehfooz
        $this->sync([$this->op('vehicle_update', 'p3-veh-3', [
            'id' => $vehicle->id,
            'base_updated_at' => now()->subDay()->toIso8601String(),
            'name' => 'Stale Truck', 'plate_number' => 'XYZ-999',
            'driver_id' => null, 'driver_name' => null, 'driver_phone' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'review');

        $this->assertSame('Truck 9', $vehicle->fresh()->name);
    }

    public function test_unit_and_location_create_update(): void
    {
        $this->sync([
            $this->op('unit_create', 'p3-unit-1', [
                'temp_id' => 'tmp_unit_1', 'name' => 'Box', 'code' => 'box', 'applies_to' => 'wholesale', 'is_active' => true,
            ]),
            $this->op('location_create', 'p3-loc-1', [
                'temp_id' => 'tmp_loc_1', 'name' => 'Shop Counter', 'type' => 'shop', 'warehouse_id' => null, 'is_active' => true,
            ]),
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced');

        $unit = Unit::where('code', 'box')->firstOrFail();
        $location = Location::where('name', 'Shop Counter')->firstOrFail();

        $this->sync([
            $this->op('unit_update', 'p3-unit-2', [
                'id' => $unit->id,
                'base_updated_at' => $unit->fresh()->updated_at->toIso8601String(),
                'name' => 'Big Box', 'code' => 'box', 'applies_to' => 'wholesale', 'is_active' => true,
            ]),
            $this->op('location_update', 'p3-loc-2', [
                'id' => $location->id,
                'base_updated_at' => $location->fresh()->updated_at->toIso8601String(),
                'name' => 'Main Counter', 'type' => 'shop', 'warehouse_id' => null, 'is_active' => true,
            ]),
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced');

        $this->assertSame('Big Box', $unit->fresh()->name);
        $this->assertSame('Main Counter', $location->fresh()->name);
    }

    // ── Security: cross-tenant + permissions + toggles ────────────────────

    public function test_cross_tenant_product_update_rejected(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');
        $otherProduct = Product::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other Product',
            'sku'       => 'OTHER-1',
            'unit'      => 'pcs',
            'is_active' => true,
        ]);
        $otherProduct->prices()->create(['type' => 'retail', 'price' => 50]);

        $payload = $this->productUpdatePayload($otherProduct, ['retail_price' => 1]);

        $this->sync([$this->op('product_update', 'p3-xt-1', $payload)])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'error');

        $this->assertSame(50.0, (float) $otherProduct->fresh()->retailPrice());
    }

    public function test_user_without_products_permission_cannot_sync_product_ops(): void
    {
        $shopkeeper = $this->makeTenantUser($this->tenant, 'Shopkeeper');

        $this->sync(
            [$this->op('product_create', 'p3-perm-1', $this->productPayload(['temp_id' => 'tmp_perm_1']))],
            $shopkeeper
        )->assertOk()->assertJsonPath('results.0.status', 'error');

        $this->assertSame(0, Product::where('client_ref', 'p3-perm-1')->count());
    }

    public function test_master_ops_rejected_when_offline_disabled(): void
    {
        $this->enableOffline(global: false);

        $this->sync([$this->op('product_create', 'p3-off-1', $this->productPayload(['temp_id' => 'tmp_off_1']))])
            ->assertForbidden();
    }

    // ── Offline user create ───────────────────────────────────────────────

    public function test_user_create_returns_temp_password_and_forces_change(): void
    {
        $response = $this->sync([$this->op('user_create', 'p3-user-1', [
            'temp_id'   => 'tmp_user_1',
            'name'      => 'Offline Cashier',
            'email'     => 'cashier@example.test',
            'role'      => 'Shopkeeper',
            'phone'     => '03009998877',
            'vehicle_id' => null,
            'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $tempPassword = $response->json('results.0.temp_password');
        $this->assertNotEmpty($tempPassword);

        $user = User::where('email', 'cashier@example.test')->firstOrFail();
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue($user->hasRole('Shopkeeper'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($tempPassword, $user->password));

        // Pehle login par dashboard band — profile par bheja jaye
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('profile.edit'));

        // Password badalne par flag saaf, dashboard khul jaye
        $this->actingAs($user)->put(route('password.update'), [
            'current_password'      => $tempPassword,
            'password'              => 'NewStrongPass1',
            'password_confirmation' => 'NewStrongPass1',
        ])->assertSessionHasNoErrors();

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_user_create_rejects_super_admin_role_and_foreign_email(): void
    {
        $this->sync([$this->op('user_create', 'p3-user-2', [
            'temp_id' => 'tmp_user_2', 'name' => 'Bad Actor', 'email' => 'bad@example.test',
            'role' => 'Super Admin', 'phone' => null, 'vehicle_id' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'error');

        $this->assertSame(0, User::where('email', 'bad@example.test')->count());

        // Dusre tenant ka email — error, koi leak nahi
        $otherTenant = $this->makeTenant('other-tenant');
        User::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other User',
            'email'     => 'taken@example.test',
            'password'  => bcrypt('whatever123'),
            'is_active' => true,
        ]);

        $this->sync([$this->op('user_create', 'p3-user-3', [
            'temp_id' => 'tmp_user_3', 'name' => 'Copy Cat', 'email' => 'taken@example.test',
            'role' => 'Shopkeeper', 'phone' => null, 'vehicle_id' => null, 'is_active' => true,
        ])])->assertOk()->assertJsonPath('results.0.status', 'error');
    }

    // ── Bootstrap v3 ──────────────────────────────────────────────────────

    public function test_bootstrap_v3_contains_master_dashboard_and_reports_without_cost(): void
    {
        Category::create(['tenant_id' => $this->tenant->id, 'name' => 'General', 'slug' => 'general', 'is_active' => true]);
        Unit::create(['tenant_id' => $this->tenant->id, 'name' => 'Piece', 'code' => 'pcs', 'applies_to' => 'retail', 'is_active' => true]);
        Warehouse::create(['tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse', 'is_active' => true]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Baqaya Customer',
            'type' => 'retail', 'phone' => '03001112223', 'is_active' => true,
        ]);
        Sale::create([
            'tenant_id'    => $this->tenant->id,
            'invoice_no'   => 'INV-P3-' . uniqid(),
            'customer_id'  => $customer->id,
            'location_id'  => $this->warehouseLocation->id,
            'type'         => 'retail',
            'total_amount' => 1000,
            'paid_amount'  => 400,
            'due_amount'   => 600,
            'created_by'   => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('snapshot_version', 3);

        $data = $response->json();

        $this->assertSame('General', $data['categories'][0]['name']);
        $this->assertSame('pcs', $data['units'][0]['code']);
        $this->assertSame('Main Warehouse', $data['warehouses'][0]['name']);
        $this->assertNotEmpty($data['products'][0]['updated_at']);
        $this->assertArrayNotHasKey('cost_price', $data['products'][0]);

        $this->assertSame(1000.0, (float) $data['dashboard']['today_sales_total']);
        $this->assertSame(600.0, (float) $data['dashboard']['total_receivable']);
        $this->assertSame(20.0, (float) $data['dashboard']['total_stock_qty']);

        $this->assertSame(1000.0, (float) $data['reports']['daily_sales'][0]['total']);
        $this->assertSame('Baqaya Customer', $data['reports']['baqaya_list'][0]['name']);
        $this->assertSame(600.0, (float) $data['reports']['baqaya_list'][0]['due']);
        $this->assertNotEmpty($data['reports']['stock_summary']);
        $this->assertTrue($data['user']['can']['manage_products']);
        $this->assertTrue($data['user']['can']['view_reports']);

        // Tenant scope: dusre tenant ka data na aaye
        $otherTenant = $this->makeTenant('other-tenant');
        Category::create(['tenant_id' => $otherTenant->id, 'name' => 'Foreign Cat', 'slug' => 'foreign', 'is_active' => true]);
        $names = collect($data['categories'])->pluck('name');
        $this->assertFalse($names->contains('Foreign Cat'));
    }
}
