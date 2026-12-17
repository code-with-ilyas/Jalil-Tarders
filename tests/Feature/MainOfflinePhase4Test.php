<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\OfflineDevice;
use App\Models\OfflineSyncLog;
use App\Models\OfflineSyncReview;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Main-system Offline Phase 4 (hardening) backend tests.
 *
 * Scope: device PIN lock (salted SHA-256 verifier, profile set/remove,
 * admin reset), sync history/audit (devices + per-batch logs, main +
 * driver), Admin Review improvements (filters, bulk dismiss, CSV,
 * age badge), multi-device contention (stock floor + reviews,
 * price conflict, cross-device dedupe), driver SW scope fix.
 */
class MainOfflinePhase4Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $warehouseLocation;
    private Product $product;
    private Customer $customer;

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

        $this->product = $this->makeProduct('Test Product', 100);
        $this->setStock($this->product, $this->warehouseLocation, 10);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Test Customer',
            'phone'     => '03001234567',
            'type'      => 'retail',
            'is_active' => true,
        ]);

        $this->enableOffline();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function makeProduct(string $name, float $retail): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => 'SKU-' . uniqid(),
            'unit'           => 'pcs',
            'wholesale_unit' => 'carton',
            'cost_price'     => 55,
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

    private function stockQty(Product $product, Location $location): float
    {
        return (float) (Stock::where('location_id', $location->id)->where('product_id', $product->id)->value('quantity') ?? 0);
    }

    private function enableOffline(): void
    {
        SiteSetting::setMainOfflineEnabled(true);

        $modules = Tenant::defaultModules();
        $modules[] = 'offline';
        $this->tenant->update(['enabled_modules' => $modules]);
        $this->tenant->refresh();
    }

    private function op(string $kind, string $clientRef, array $payload): array
    {
        return [
            'kind'              => $kind,
            'client_ref'        => $clientRef,
            'client_created_at' => now()->subHour()->toIso8601String(),
            'payload'           => $payload,
        ];
    }

    private function saleOp(string $ref, float $qty, float $paid = 0): array
    {
        return $this->op('sale', $ref, [
            'location_id' => $this->warehouseLocation->id,
            'customer_id' => $this->customer->id,
            'type'        => 'retail',
            'paid_amount' => $paid,
            'discount'    => 0,
            'items'       => [[
                'product_id' => $this->product->id,
                'quantity'   => $qty,
                'unit_price' => 100,
            ]],
        ]);
    }

    private function sync(array $ops, ?User $as = null, array $device = [])
    {
        return $this->actingAs($as ?? $this->admin)
            ->postJson(route('offline.sync'), array_merge(['ops' => $ops], $device));
    }

    private function makeReview(array $overrides = []): OfflineSyncReview
    {
        return OfflineSyncReview::create(array_merge([
            'tenant_id'     => $this->tenant->id,
            'type'          => OfflineSyncReview::TYPE_STOCK_SHORT,
            'product_id'    => $this->product->id,
            'location_id'   => $this->warehouseLocation->id,
            'requested_qty' => 10,
            'available_qty' => 4,
            'shortfall_qty' => 6,
            'status'        => OfflineSyncReview::STATUS_PENDING,
        ], $overrides));
    }

    // ── Device PIN ───────────────────────────────────────────────────────

    public function test_pin_set_stores_salted_hash_and_bootstrap_carries_verifier(): void
    {
        $this->actingAs($this->admin)
            ->post(route('profile.offline-pin.store'), [
                'current_password' => 'password',
                'pin'              => '1234',
                'pin_confirmation' => '1234',
            ])->assertRedirect()->assertSessionHas('success');

        $this->admin->refresh();
        $this->assertTrue($this->admin->hasOfflinePin());
        $this->assertNotSame('1234', $this->admin->offline_pin_hash);
        $this->assertSame(hash('sha256', $this->admin->offline_pin_salt . ':1234'), $this->admin->offline_pin_hash);
        $this->assertTrue($this->admin->verifyOfflinePin('1234'));
        $this->assertFalse($this->admin->verifyOfflinePin('9999'));

        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('snapshot_version', 4)
            ->assertJsonPath('user.pin.salt', $this->admin->offline_pin_salt)
            ->assertJsonPath('user.pin.hash', $this->admin->offline_pin_hash);
    }

    public function test_bootstrap_pin_is_null_when_not_set(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('user.pin', null);
    }

    public function test_pin_set_rejects_wrong_password_and_bad_format(): void
    {
        $this->actingAs($this->admin)
            ->post(route('profile.offline-pin.store'), [
                'current_password' => 'wrong-password',
                'pin'              => '1234',
                'pin_confirmation' => '1234',
            ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->admin)
            ->post(route('profile.offline-pin.store'), [
                'current_password' => 'password',
                'pin'              => '12ab',
                'pin_confirmation' => '12ab',
            ])->assertSessionHasErrors('pin');

        $this->assertFalse($this->admin->fresh()->hasOfflinePin());
    }

    public function test_pin_remove_and_admin_reset(): void
    {
        $this->admin->setOfflinePin('4321');
        $cashier = $this->makeTenantUser($this->tenant, 'Cashier');
        $cashier->setOfflinePin('1111');

        // Apna PIN hatana (password ke sath)
        $this->actingAs($this->admin)
            ->delete(route('profile.offline-pin.destroy'), ['current_password' => 'password'])
            ->assertSessionHas('success');
        $this->assertFalse($this->admin->fresh()->hasOfflinePin());

        // Admin doosre user ka PIN reset kar sakta hai
        $this->actingAs($this->admin)
            ->post(route('users.reset-offline-pin', $cashier))
            ->assertSessionHas('success');
        $this->assertFalse($cashier->fresh()->hasOfflinePin());
    }

    public function test_admin_cannot_reset_other_tenant_pin(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');
        $otherUser = $this->makeTenantUser($otherTenant);
        $otherUser->setOfflinePin('2222');

        $this->actingAs($this->admin)
            ->post(route('users.reset-offline-pin', $otherUser))
            ->assertForbidden();

        $this->assertTrue($otherUser->fresh()->hasOfflinePin());
    }

    // ── Devices + sync logs ──────────────────────────────────────────────

    public function test_bootstrap_registers_device_with_snapshot_time(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap', ['device_id' => 'dev-test-1', 'device_label' => 'Windows PC — Chrome']))
            ->assertOk();

        $device = OfflineDevice::where('device_id', 'dev-test-1')->first();
        $this->assertNotNull($device);
        $this->assertSame($this->admin->id, $device->user_id);
        $this->assertSame('main', $device->source);
        $this->assertSame('Windows PC — Chrome', $device->label);
        $this->assertNotNull($device->last_seen_at);
        $this->assertNotNull($device->last_snapshot_at);
    }

    public function test_sync_records_log_with_counts_and_device(): void
    {
        $device = ['device_id' => 'dev-sync-1', 'device_label' => 'Android — Chrome'];

        // 1 synced sale (stock 10, qty 4) + 1 duplicate (same ref dobara) + 1 error (bad kind)
        $this->sync([
            $this->saleOp('p4-sale-1', 4, 400),
            $this->saleOp('p4-sale-1', 4, 400),
            $this->op('unknown_kind', 'p4-bad-1', []),
        ], null, $device)->assertOk();

        $log = OfflineSyncLog::latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('main', $log->source);
        $this->assertSame('dev-sync-1', $log->device_id);
        $this->assertSame(3, $log->ops_count);
        $this->assertSame(1, $log->synced_count);
        $this->assertSame(1, $log->duplicate_count);
        $this->assertSame(1, $log->error_count);
        $this->assertNotNull($log->started_at);
        $this->assertNotNull($log->finished_at);

        $this->assertSame(1, OfflineDevice::where('device_id', 'dev-sync-1')->count());

        // Doosri sync usi device par — naya log, device row wohi
        $this->sync([$this->saleOp('p4-sale-2', 1, 100)], null, $device)->assertOk();
        $this->assertSame(2, OfflineSyncLog::count());
        $this->assertSame(1, OfflineDevice::where('device_id', 'dev-sync-1')->count());
    }

    public function test_sync_log_counts_reviews(): void
    {
        // Stock 10, sale 14 → stock floor 0 + review
        $this->sync([$this->saleOp('p4-sale-short', 14, 1400)])->assertOk();

        $log = OfflineSyncLog::latest()->first();
        $this->assertSame(1, $log->review_count);
        $this->assertSame(0.0, $this->stockQty($this->product, $this->warehouseLocation));
    }

    public function test_driver_sync_records_driver_log(): void
    {
        SiteSetting::setDriverOfflineEnabled(true);
        $driver = $this->makeTenantUser($this->tenant, 'Driver');

        // Driver ko gaari assign (driver routes ke liye zaroori)
        $vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Vehicle Stock',
            'type'      => 'vehicle',
            'is_active' => true,
        ]);
        \App\Models\Vehicle::create([
            'tenant_id'    => $this->tenant->id,
            'name'         => 'Truck 1',
            'plate_number' => 'ABC-123',
            'location_id'  => $vehicleLocation->id,
            'driver_id'    => $driver->id,
        ]);

        $this->actingAs($driver)
            ->postJson(route('driver.offline.sync'), [
                'device_id'    => 'dev-driver-1',
                'device_label' => 'Android — Chrome',
                'operations'   => [[
                    'client_ref' => 'OFFCUST-p4-1',
                    'kind'       => 'customer',
                    'payload'    => ['name' => 'Driver Customer', 'phone' => '03009998877', 'temp_id' => 'tmp_c1'],
                ]],
            ])->assertOk();

        $log = OfflineSyncLog::where('source', 'driver')->first();
        $this->assertNotNull($log);
        $this->assertSame($driver->id, $log->user_id);
        $this->assertSame(1, $log->ops_count);
        $this->assertSame(1, $log->synced_count);
        $this->assertSame(1, OfflineDevice::where('device_id', 'dev-driver-1')->where('source', 'driver')->count());
    }

    public function test_sync_history_page_loads_with_filters(): void
    {
        $this->sync([$this->saleOp('p4-hist-1', 1, 100)], null, ['device_id' => 'dev-hist-1', 'device_label' => 'Windows PC — Chrome'])->assertOk();

        $this->actingAs($this->admin)
            ->get(route('offline-sync-history.index'))
            ->assertOk()
            ->assertSee('Sync History')
            ->assertSee('Windows PC — Chrome');

        $this->actingAs($this->admin)
            ->get(route('offline-sync-history.index', ['source' => 'driver']))
            ->assertOk()
            ->assertSee('Abhi tak koi sync record nahi hai.');
    }

    // ── Admin Review improvements ────────────────────────────────────────

    public function test_review_filters_by_type_search_and_date(): void
    {
        $this->makeReview(['type' => OfflineSyncReview::TYPE_STOCK_SHORT]);
        $this->makeReview(['type' => OfflineSyncReview::TYPE_RETURN_EXCESS]);
        $old = $this->makeReview(['type' => OfflineSyncReview::TYPE_STOCK_SHORT]);
        $old->forceFill(['created_at' => now()->subDays(5)])->save();

        $filtered = $this->actingAs($this->admin)
            ->get(route('offline-reviews.index', ['type' => 'return_excess']))
            ->assertOk();
        $this->assertSame(1, $filtered->viewData('reviews')->total());
        $this->assertSame('return_excess', $filtered->viewData('reviews')->first()->type);

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index', ['q' => 'Test Product']))
            ->assertOk()
            ->assertSee('Test Product');

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index', ['q' => 'no-such-product-xyz']))
            ->assertOk()
            ->assertSee('Is list mein koi review nahi hai.');

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index', ['date_from' => now()->subDay()->toDateString()]))
            ->assertOk()
            ->assertDontSee('3+ Din Purana');
    }

    public function test_old_pending_badge_logic(): void
    {
        $fresh = $this->makeReview();
        $old = $this->makeReview();
        $old->forceFill(['created_at' => now()->subDays(4)])->save();

        $this->assertFalse($fresh->isOldPending());
        $this->assertTrue($old->fresh()->isOldPending());

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index'))
            ->assertOk()
            ->assertSee('3+ Din Purana');
    }

    public function test_bulk_dismiss_only_pending_selected(): void
    {
        $r1 = $this->makeReview();
        $r2 = $this->makeReview();
        $r3 = $this->makeReview();
        $resolved = $this->makeReview(['status' => OfflineSyncReview::STATUS_RESOLVED]);

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.bulk-dismiss'), [
                'review_ids' => [$r1->id, $r2->id, $resolved->id],
                'note'       => 'Godam count theek hai',
            ])->assertSessionHas('success');

        $this->assertSame('dismissed', $r1->fresh()->status);
        $this->assertSame('dismissed', $r2->fresh()->status);
        $this->assertSame('Godam count theek hai', $r1->fresh()->note);
        $this->assertSame('pending', $r3->fresh()->status);
        $this->assertSame('resolved', $resolved->fresh()->status);
    }

    public function test_review_csv_export(): void
    {
        $this->makeReview();
        $this->makeReview(['type' => OfflineSyncReview::TYPE_RETURN_EXCESS]);

        $response = $this->actingAs($this->admin)
            ->get(route('offline-reviews.export', ['status' => 'pending']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Reference', $csv);
        $this->assertStringContainsString('Test Product', $csv);
        $this->assertStringContainsString('Sale return zyada', $csv);
    }

    // ── Multi-device contention ──────────────────────────────────────────

    public function test_two_devices_selling_same_stock_floor_and_review(): void
    {
        $deviceB = $this->makeTenantUser($this->tenant, 'Cashier');

        // Device A: 8 bechta hai (stock 10 → 2)
        $this->sync([$this->saleOp('md-a-1', 8, 800)], $this->admin, ['device_id' => 'dev-a'])
            ->assertOk()->assertJsonPath('results.0.status', 'synced');
        $this->assertSame(2.0, $this->stockQty($this->product, $this->warehouseLocation));

        // Device B: offline mein 8 bech chuka tha — sync par sirf 2 available
        $this->sync([$this->saleOp('md-b-1', 8, 300)], $deviceB, ['device_id' => 'dev-b'])
            ->assertOk()->assertJsonPath('results.0.status', 'review');

        // Stock kabhi negative nahi, kami review mein
        $this->assertSame(0.0, $this->stockQty($this->product, $this->warehouseLocation));
        $review = OfflineSyncReview::where('type', 'stock_short')->latest()->first();
        $this->assertNotNull($review);
        $this->assertSame(6.0, (float) $review->shortfall_qty);

        // Baqaya consistent: A due 0 (800/800), B due 500 (800-300)
        $this->assertSame(500.0, (float) Sale::where('customer_id', $this->customer->id)->sum('due_amount'));

        // Dono devices ke logs alag alag
        $this->assertSame(1, OfflineSyncLog::where('device_id', 'dev-a')->count());
        $this->assertSame(1, OfflineSyncLog::where('device_id', 'dev-b')->count());
    }

    public function test_same_client_ref_from_two_devices_dedupes(): void
    {
        $deviceB = $this->makeTenantUser($this->tenant, 'Cashier');

        $this->sync([$this->saleOp('md-same-ref', 2, 200)], $this->admin, ['device_id' => 'dev-a'])
            ->assertOk()->assertJsonPath('results.0.status', 'synced');

        $this->sync([$this->saleOp('md-same-ref', 2, 200)], $deviceB, ['device_id' => 'dev-b'])
            ->assertOk()->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, Sale::where('client_ref', 'md-same-ref')->count());
        $this->assertSame(8.0, $this->stockQty($this->product, $this->warehouseLocation));
    }

    public function test_price_conflict_from_second_device(): void
    {
        // Doosra Admin (price edit ki permission ke sath) doosre device se
        $deviceB = $this->makeTenantUser($this->tenant, 'Admin');
        $staleBase = $this->product->fresh()->updated_at->toIso8601String();

        // Device A online price badalta hai (server version aage barh gaya)
        $this->product->prices()->where('type', 'retail')->update(['price' => 120]);
        $this->product->forceFill(['updated_at' => now()->addMinutes(5)])->save();

        // Device B purani snapshot se price 150 sync karta hai → conflict
        $this->sync([$this->op('product_update', 'md-price-1', [
            'id'              => $this->product->id,
            'base_updated_at' => $staleBase,
            'name'            => $this->product->name,
            'sku'             => $this->product->sku,
            'unit'            => 'pcs',
            'wholesale_unit'  => 'carton',
            'unit_size'       => $this->product->unit_size,
            'category'        => $this->product->category,
            'retail_price'    => 150,
            'wholesale_price' => 100,
            'cost_price'      => 55,
        ])], $deviceB, ['device_id' => 'dev-b'])
            ->assertOk()->assertJsonPath('results.0.status', 'review');

        // Server price mehfooz (120), conflict review bana
        $this->assertSame(120.0, (float) $this->product->fresh()->retailPrice());
        $this->assertSame(1, OfflineSyncReview::where('type', 'master_conflict')->count());
    }

    // ── SW scope fix (static contract) ───────────────────────────────────

    public function test_driver_sw_scoped_to_driver_path(): void
    {
        $driverJs = file_get_contents(public_path('js/driver-offline.js'));
        $this->assertStringContainsString("scope: '/driver/'", $driverJs);
        $this->assertStringNotContainsString("register('/driver-sw.js', { scope: '/' })", $driverJs);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('/driver/', $manifest['scope']);

        $mainSw = file_get_contents(public_path('main-sw.js'));
        $this->assertStringContainsString("startsWith('/driver/')", $mainSw);
    }
}
