<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Location;
use App\Models\OfflineSyncReview;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Main-system Offline Phase 1 backend tests.
 *
 * Rules under test (user-approved):
 *  1. Stock-short sale sync par record hoti hai, stock 0 par floor hota hai
 *     (kabhi negative nahi), shortfall Admin Review mein jata hai.
 *  2. Main offline sirf tab chalta hai jab Super Admin global toggle AUR
 *     tenant ka 'offline' module dono ON hon (dono default OFF).
 */
class MainOfflinePhase1Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $location;
    private Product $product;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin  = $this->makeTenantUser($this->tenant);

        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        $this->product = $this->makeProduct($this->tenant, 'Test Product', 100, 80, 55);
        $this->setStock($this->product, $this->location, 10, 0);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Test Customer',
            'type'      => 'retail',
            'phone'     => '03001234567',
            'is_active' => true,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function makeProduct(Tenant $tenant, string $name, float $retail, float $wholesale, ?float $cost = null): Product
    {
        $product = Product::create([
            'tenant_id'      => $tenant->id,
            'name'           => $name,
            'sku'            => 'SKU-' . uniqid(),
            'unit'           => 'pcs',
            'wholesale_unit' => 'carton',
            'cost_price'     => $cost,
            'is_active'      => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => $retail]);
        $product->prices()->create(['type' => 'wholesale', 'price' => $wholesale]);

        return $product;
    }

    private function setStock(Product $product, Location $location, float $qty, float $reserved = 0): Stock
    {
        return Stock::updateOrCreate(
            ['location_id' => $location->id, 'product_id' => $product->id],
            ['tenant_id' => $product->tenant_id, 'quantity' => $qty, 'reserved_quantity' => $reserved]
        );
    }

    private function stockQty(Product $product, Location $location): float
    {
        return (float) (Stock::where('location_id', $location->id)
            ->where('product_id', $product->id)
            ->value('quantity') ?? 0);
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

    private function saleOp(string $clientRef, array $items, array $payloadOverrides = [], ?string $clientCreatedAt = null): array
    {
        return [
            'kind'              => 'sale',
            'client_ref'        => $clientRef,
            'client_created_at' => $clientCreatedAt ?? now()->subDay()->toIso8601String(),
            'payload'           => array_merge([
                'customer_id' => $this->customer->id,
                'location_id' => $this->location->id,
                'type'        => 'retail',
                'paid_amount' => 0,
                'discount'    => 0,
                'items'       => $items,
            ], $payloadOverrides),
        ];
    }

    private function sync(array $ops, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)
            ->postJson(route('offline.sync'), ['ops' => $ops]);
    }

    private function makeExistingSale(float $total, float $paidAtSale): Sale
    {
        return Sale::create([
            'tenant_id'    => $this->tenant->id,
            'invoice_no'   => 'INV-EXIST-' . uniqid(),
            'customer_id'  => $this->customer->id,
            'location_id'  => $this->location->id,
            'type'         => 'retail',
            'total_amount' => $total,
            'paid_amount'  => $paidAtSale,
            'due_amount'   => $total - $paidAtSale,
            'created_by'   => $this->admin->id,
        ]);
    }

    // ── Toggle matrix ────────────────────────────────────────────────────

    public function test_bootstrap_403_when_global_toggle_off(): void
    {
        $this->enableOffline(global: false, tenantModule: true);

        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertStatus(403)
            ->assertJsonPath('reason', 'global_off');

        $this->sync([$this->saleOp('ref-g1', [
            ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
        ])])->assertStatus(403);

        $this->assertSame(0, Sale::count());
    }

    public function test_bootstrap_403_when_tenant_module_off(): void
    {
        // Tenant ke enabled_modules null hain (legacy) — offline phir bhi OFF rehna chahiye
        SiteSetting::setMainOfflineEnabled(true);
        $this->assertFalse($this->tenant->fresh()->offlineEnabled());

        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertStatus(403)
            ->assertJsonPath('reason', 'tenant_off');

        // Module list mojood ho lekin 'offline' na ho — tab bhi OFF
        $this->enableOffline(global: true, tenantModule: false);
        $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertStatus(403)
            ->assertJsonPath('reason', 'tenant_off');
    }

    public function test_super_admin_toggle_flips_main_offline_setting(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->assertFalse(SiteSetting::isMainOfflineEnabled());

        $this->actingAs($superAdmin)
            ->post(route('admin.toggle-main-offline-pwa'))
            ->assertRedirect();

        $this->assertTrue(SiteSetting::isMainOfflineEnabled());
        // Driver toggle is se affect nahi hona chahiye
        $this->assertFalse(SiteSetting::isDriverOfflineEnabled());

        $this->actingAs($superAdmin)
            ->post(route('admin.toggle-main-offline-pwa'))
            ->assertRedirect();

        $this->assertFalse(SiteSetting::isMainOfflineEnabled());
    }

    public function test_tenant_user_cannot_flip_super_admin_toggle(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.toggle-main-offline-pwa'))
            ->assertStatus(403);

        $this->assertFalse(SiteSetting::isMainOfflineEnabled());
    }

    public function test_offline_module_is_opt_in_for_new_tenants(): void
    {
        $this->assertNotContains('offline', Tenant::defaultModules());
        $this->assertArrayHasKey('offline', Tenant::AVAILABLE_MODULES);

        $fresh = $this->makeTenant('fresh-tenant');
        $this->assertFalse($fresh->offlineEnabled());
        // Baqi legacy modules khali list par ON rehte hain
        $this->assertTrue($fresh->hasModule('pos'));
    }

    // ── Bootstrap ────────────────────────────────────────────────────────

    public function test_bootstrap_returns_tenant_scoped_snapshot_without_cost_price(): void
    {
        $this->enableOffline();
        $this->setStock($this->product, $this->location, 10, 3);
        $this->makeExistingSale(1000, 400); // customer due 600

        // Dusra tenant — iska data snapshot mein nahi aana chahiye
        $otherTenant   = $this->makeTenant('other-tenant');
        $otherProduct  = $this->makeProduct($otherTenant, 'Other Product', 999, 888, 777);
        $otherLocation = Location::create([
            'tenant_id' => $otherTenant->id, 'name' => 'Other WH', 'type' => 'warehouse', 'is_active' => true,
        ]);
        $this->setStock($otherProduct, $otherLocation, 50, 0);
        Customer::create([
            'tenant_id' => $otherTenant->id, 'name' => 'Other Customer', 'type' => 'retail',
            'phone' => '03999999999', 'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('snapshot_version', 3)
            ->assertJsonPath('tenant.id', $this->tenant->id)
            ->assertJsonPath('user.can.create_sale', true);

        $data = $response->json();

        $productIds = collect($data['products'])->pluck('id')->all();
        $this->assertContains($this->product->id, $productIds);
        $this->assertNotContains($otherProduct->id, $productIds);

        $ownProduct = collect($data['products'])->firstWhere('id', $this->product->id);
        $this->assertSame(100.0, (float) $ownProduct['retail_price']);
        $this->assertArrayNotHasKey('cost_price', $ownProduct);
        $this->assertStringNotContainsString('cost_price', $response->getContent());

        $stockRow = collect($data['stock'])->firstWhere('product_id', $this->product->id);
        $this->assertSame(10.0, (float) $stockRow['quantity']);
        $this->assertSame(3.0, (float) $stockRow['reserved_quantity']);
        $this->assertSame(7.0, (float) $stockRow['available_quantity']);

        $customerRow = collect($data['customers'])->firstWhere('id', $this->customer->id);
        $this->assertSame(600.0, (float) $customerRow['due']);
        $this->assertNotContains('03999999999', collect($data['customers'])->pluck('phone')->all());

        $this->assertContains('Rent', $data['expense_categories']);
        $this->assertNotEmpty($data['server_time']);
        $this->assertNotEmpty($data['csrf_token']);
    }

    // ── Sale sync ────────────────────────────────────────────────────────

    public function test_sale_sync_creates_sale_deducts_stock_and_sets_due(): void
    {
        $this->enableOffline();

        $response = $this->sync([$this->saleOp('sale-ref-1', [
            ['product_id' => $this->product->id, 'quantity' => 3, 'unit_price' => 100],
        ], ['paid_amount' => 200])])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced');

        $sale = Sale::firstOrFail();
        $this->assertSame('sale-ref-1', $sale->client_ref);
        $this->assertStringStartsWith('INV-', $sale->invoice_no);
        $this->assertSame(300.0, (float) $sale->total_amount);
        $this->assertSame(200.0, (float) $sale->paid_amount);
        $this->assertSame(100.0, (float) $sale->due_amount);
        $this->assertSame('credit', $sale->payment_type);
        // Offline bill ki tareekh sale_date mein aati hai
        $this->assertSame(now()->subDay()->toDateString(), $sale->sale_date->toDateString());

        $this->assertSame(7.0, $this->stockQty($this->product, $this->location));
        $this->assertSame($sale->id, $response->json('results.0.server_id'));
        $this->assertSame(0, OfflineSyncReview::count());
    }

    public function test_sale_sync_keeps_client_price_and_discount(): void
    {
        $this->enableOffline();

        // Catalog price 100 hai, offline bill par 90 laga tha — wahi rehna chahiye
        $this->sync([$this->saleOp('sale-ref-price', [
            ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 90],
        ], ['discount' => 20, 'paid_amount' => 100])])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced');

        $sale = Sale::firstOrFail();
        $this->assertSame(180.0, (float) $sale->sub_total);
        $this->assertSame(20.0, (float) $sale->discount);
        $this->assertSame(160.0, (float) $sale->total_amount);
        $this->assertSame(60.0, (float) $sale->due_amount);
        $this->assertSame(90.0, (float) $sale->items->first()->unit_price);
    }

    public function test_duplicate_sale_client_ref_creates_no_second_sale(): void
    {
        $this->enableOffline();

        $op = $this->saleOp('sale-ref-dup', [
            ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100],
        ], ['paid_amount' => 200]);

        $this->sync([$op])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $this->sync([$op])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('duplicate_count', 1);

        $this->assertSame(1, Sale::count());
        $this->assertSame(8.0, $this->stockQty($this->product, $this->location));
    }

    public function test_stock_short_sale_floors_at_zero_and_creates_review(): void
    {
        $this->enableOffline();
        $this->setStock($this->product, $this->location, 7, 0);

        // Stock 7, sale 10 → sale record hogi, stock 0, shortfall 3 review mein
        $this->sync([$this->saleOp('sale-ref-short', [
            ['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 100],
        ], ['paid_amount' => 1000])])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('review_count', 1)
            ->assertJsonPath('results.0.shortfalls.0.shortfall_qty', 3);

        $sale = Sale::firstOrFail();
        $this->assertSame(1000.0, (float) $sale->total_amount);
        $this->assertSame(0.0, $this->stockQty($this->product, $this->location));

        $review = OfflineSyncReview::firstOrFail();
        $this->assertSame($sale->id, $review->sale_id);
        $this->assertSame($this->product->id, $review->product_id);
        $this->assertSame($this->location->id, $review->location_id);
        $this->assertSame(10.0, (float) $review->requested_qty);
        $this->assertSame(7.0, (float) $review->available_qty);
        $this->assertSame(3.0, (float) $review->shortfall_qty);
        $this->assertSame(OfflineSyncReview::STATUS_PENDING, $review->status);
    }

    public function test_stock_short_respects_reserved_quantity(): void
    {
        $this->enableOffline();
        // Quantity 7 lekin 2 reserved → available sirf 5
        $this->setStock($this->product, $this->location, 7, 2);

        $this->sync([$this->saleOp('sale-ref-reserved', [
            ['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 100],
        ], ['paid_amount' => 1000])])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'review');

        // 5 deduct hue, quantity 2 bachi (reserved mehfooz), kabhi negative nahi
        $this->assertSame(2.0, $this->stockQty($this->product, $this->location));

        $review = OfflineSyncReview::firstOrFail();
        $this->assertSame(5.0, (float) $review->available_qty);
        $this->assertSame(5.0, (float) $review->shortfall_qty);
    }

    public function test_sale_sync_without_stock_row_creates_full_shortfall_review(): void
    {
        $this->enableOffline();
        $noStockProduct = $this->makeProduct($this->tenant, 'No Stock Product', 50, 40);

        $this->sync([$this->saleOp('sale-ref-nostock', [
            ['product_id' => $noStockProduct->id, 'quantity' => 2, 'unit_price' => 50],
        ], ['paid_amount' => 100])])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'review');

        $review = OfflineSyncReview::firstOrFail();
        $this->assertSame(0.0, (float) $review->available_qty);
        $this->assertSame(2.0, (float) $review->shortfall_qty);
        $this->assertSame(0.0, $this->stockQty($noStockProduct, $this->location));
    }

    // ── Payment sync ─────────────────────────────────────────────────────

    public function test_payment_sync_recalculates_customer_due(): void
    {
        $this->enableOffline();
        $sale = $this->makeExistingSale(1000, 400); // due 600

        $op = [
            'kind'       => 'payment',
            'client_ref' => 'pay-ref-1',
            'payload'    => [
                'customer_id'    => $this->customer->id,
                'amount'         => 250,
                'payment_method' => 'cash',
            ],
        ];

        $this->sync([$op])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.customer_due', 350);

        $payment = Payment::firstOrFail();
        $this->assertSame('pay-ref-1', $payment->reference_no);
        $this->assertSame(350.0, (float) $sale->fresh()->due_amount);
        $this->assertSame(650.0, (float) $sale->fresh()->paid_amount);

        // Dobara sync — duplicate, due mazeed kam nahi hoga
        $this->sync([$op])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, Payment::count());
        $this->assertSame(350.0, (float) $sale->fresh()->due_amount);
    }

    // ── Customer sync + temp-id mapping ──────────────────────────────────

    public function test_customer_dedupe_by_phone_and_temp_id_resolves_queued_sale(): void
    {
        $this->enableOffline();

        $ops = [
            [
                'kind'       => 'customer',
                'client_ref' => 'cust-ref-1',
                'payload'    => [
                    'temp_id' => 'tmp-cust-1',
                    'name'    => 'Same Phone Different Name',
                    'phone'   => '03001234567', // mojooda customer ka phone
                    'type'    => 'retail',
                ],
            ],
            [
                'kind'       => 'sale',
                'client_ref' => 'sale-ref-tmp',
                'payload'    => [
                    'temp_customer_id' => 'tmp-cust-1',
                    'location_id'      => $this->location->id,
                    'type'             => 'retail',
                    'paid_amount'      => 100,
                    'items'            => [
                        ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
                    ],
                ],
            ],
        ];

        $response = $this->sync($ops)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('results.0.server_id', $this->customer->id)
            ->assertJsonPath('results.1.status', 'synced');

        $this->assertSame($this->customer->id, $response->json('temp_id_map.tmp-cust-1'));
        $this->assertSame(1, Customer::count()); // naya customer nahi bana

        $sale = Sale::firstOrFail();
        $this->assertSame($this->customer->id, $sale->customer_id);
    }

    public function test_new_customer_sync_then_sale_uses_temp_id_map(): void
    {
        $this->enableOffline();

        $ops = [
            [
                'kind'       => 'customer',
                'client_ref' => 'cust-ref-2',
                'payload'    => [
                    'temp_id' => 'tmp-new-1',
                    'name'    => 'Offline New Customer',
                    'phone'   => '03219876543',
                    'type'    => 'wholesale',
                ],
            ],
            [
                'kind'       => 'payment',
                'client_ref' => 'pay-ref-tmp',
                'payload'    => [
                    'temp_customer_id' => 'tmp-new-1',
                    'amount'           => 500,
                    'payment_method'   => 'jazzcash',
                ],
            ],
        ];

        $response = $this->sync($ops)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced');

        $newCustomer = Customer::where('phone', '03219876543')->firstOrFail();
        $this->assertSame($newCustomer->id, $response->json('temp_id_map.tmp-new-1'));
        $this->assertSame($newCustomer->id, Payment::firstOrFail()->customer_id);
    }

    // ── Expense sync ─────────────────────────────────────────────────────

    public function test_expense_sync_and_duplicate(): void
    {
        $this->enableOffline();

        $op = [
            'kind'              => 'expense',
            'client_ref'        => 'exp-ref-1',
            'client_created_at' => now()->subDays(2)->toIso8601String(),
            'payload'           => [
                'title'          => 'Bijli Bill',
                'category'       => 'Utilities',
                'amount'         => 4500,
                'payment_method' => 'cash',
                'notes'          => 'Offline expense',
            ],
        ];

        $this->sync([$op])->assertOk()->assertJsonPath('results.0.status', 'synced');

        $expense = Expense::firstOrFail();
        $this->assertSame('exp-ref-1', $expense->client_ref);
        $this->assertSame(4500.0, (float) $expense->amount);
        $this->assertSame(now()->subDays(2)->toDateString(), $expense->expense_date->toDateString());
        $this->assertSame($this->admin->id, $expense->created_by);

        $this->sync([$op])->assertOk()->assertJsonPath('results.0.status', 'duplicate');
        $this->assertSame(1, Expense::count());
    }

    // ── Cross-tenant isolation ───────────────────────────────────────────

    public function test_cross_tenant_records_are_rejected(): void
    {
        $this->enableOffline();

        $otherTenant   = $this->makeTenant('other-tenant');
        $otherProduct  = $this->makeProduct($otherTenant, 'Other Product', 999, 888);
        $otherLocation = Location::create([
            'tenant_id' => $otherTenant->id, 'name' => 'Other WH', 'type' => 'warehouse', 'is_active' => true,
        ]);
        $otherCustomer = Customer::create([
            'tenant_id' => $otherTenant->id, 'name' => 'Other Customer', 'type' => 'retail',
            'phone' => '03999999999', 'is_active' => true,
        ]);

        $ops = [
            // Dusre tenant ka product
            $this->saleOp('xt-sale-product', [
                ['product_id' => $otherProduct->id, 'quantity' => 1, 'unit_price' => 999],
            ]),
            // Dusre tenant ki location
            $this->saleOp('xt-sale-location', [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
            ], ['location_id' => $otherLocation->id]),
            // Dusre tenant ka customer (sale)
            $this->saleOp('xt-sale-customer', [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
            ], ['customer_id' => $otherCustomer->id]),
            // Dusre tenant ka customer (payment)
            [
                'kind'       => 'payment',
                'client_ref' => 'xt-payment',
                'payload'    => [
                    'customer_id'    => $otherCustomer->id,
                    'amount'         => 100,
                    'payment_method' => 'cash',
                ],
            ],
        ];

        $response = $this->sync($ops)->assertOk();

        foreach ([0, 1, 2, 3] as $i) {
            $this->assertSame('error', $response->json("results.{$i}.status"), "op {$i} should be rejected");
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(10.0, $this->stockQty($this->product, $this->location));
    }

    // ── Permissions ──────────────────────────────────────────────────────

    public function test_user_without_sales_permission_cannot_sync_sale(): void
    {
        $this->enableOffline();
        $manager = $this->makeTenantUser($this->tenant, 'Warehouse Manager');

        // Phase 2: Warehouse Manager ko inventory ke liye catalog milta hai
        // (stock adjustments/assignments), lekin sale ki ijazat phir bhi nahi.
        $this->actingAs($manager)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('user.can.create_sale', false)
            ->assertJsonPath('user.can.stock_adjustment', true)
            ->assertJsonPath('products.0.id', $this->product->id);

        $this->sync([$this->saleOp('perm-sale-1', [
            ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
        ])], $manager)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'error');

        $this->assertSame(0, Sale::count());
    }

    // ── Admin Review ─────────────────────────────────────────────────────

    private function makeShortfallReview(): OfflineSyncReview
    {
        $this->enableOffline();
        $this->setStock($this->product, $this->location, 7, 0);

        $this->sync([$this->saleOp('sale-ref-review-' . uniqid(), [
            ['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 100],
        ], ['paid_amount' => 1000])])->assertOk();

        return OfflineSyncReview::firstOrFail();
    }

    public function test_review_resolve_adds_stock_and_marks_resolved(): void
    {
        $review = $this->makeShortfallReview();
        $this->assertSame(0.0, $this->stockQty($this->product, $this->location));

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index'))
            ->assertOk()
            ->assertSee($this->product->name)
            ->assertSee($review->sale->invoice_no);

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review), ['note' => 'Godam se stock aa gaya'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review->refresh();
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->status);
        $this->assertSame($this->admin->id, $review->resolved_by);
        $this->assertNotNull($review->resolved_at);
        $this->assertSame('Godam se stock aa gaya', $review->note);

        // Shortfall 3 stock mein wapas add ho gaya
        $this->assertSame(3.0, $this->stockQty($this->product, $this->location));

        $movement = StockMovement::where('reference_type', OfflineSyncReview::class)
            ->where('reference_id', $review->id)
            ->firstOrFail();
        $this->assertSame('manual_in', $movement->type);
        $this->assertSame(3.0, (float) $movement->quantity);

        // Dobara resolve nahi hoga
        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review))
            ->assertSessionHas('error');
        $this->assertSame(3.0, $this->stockQty($this->product, $this->location));
    }

    public function test_review_dismiss_requires_note_and_keeps_stock(): void
    {
        $review = $this->makeShortfallReview();

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.dismiss', $review), [])
            ->assertSessionHasErrors('note');

        $this->assertSame(OfflineSyncReview::STATUS_PENDING, $review->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.dismiss', $review), ['note' => 'Customer ko 7 hi diye thay, bill ghalat tha'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review->refresh();
        $this->assertSame(OfflineSyncReview::STATUS_DISMISSED, $review->status);
        $this->assertSame('Customer ko 7 hi diye thay, bill ghalat tha', $review->note);
        $this->assertSame($this->admin->id, $review->resolved_by);

        // Dismiss par stock change nahi hota
        $this->assertSame(0.0, $this->stockQty($this->product, $this->location));
    }

    public function test_reviews_page_gated_by_offline_module(): void
    {
        $this->enableOffline(global: true, tenantModule: false);

        $this->actingAs($this->admin)
            ->get(route('offline-reviews.index'))
            ->assertStatus(403);
    }

    public function test_super_admin_dashboard_shows_both_offline_toggles(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Driver Offline (PWA &amp; Auto-Sync)', false)
            ->assertSee('Main Offline (POS &amp; Office Sync)', false)
            ->assertSee(route('admin.toggle-offline-pwa'), false)
            ->assertSee(route('admin.toggle-main-offline-pwa'), false);
    }

    public function test_sales_list_shows_offline_badge_and_layout_exposes_offline_flag(): void
    {
        $this->enableOffline();

        $this->sync([$this->saleOp('sale-ref-badge', [
            ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100],
        ], ['paid_amount' => 100])])->assertOk();

        $this->actingAs($this->admin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Offline');

        // Client shell ke liye layout flag (meta tags) mojood hon
        $this->actingAs($this->admin)
            ->get(route('payments.create'))
            ->assertOk()
            ->assertSee('name="main-offline-enabled" content="1"', false)
            ->assertSee('name="main-offline-sync-url"', false);

        // POS page standalone hai — wahan bhi flag aana chahiye
        $this->actingAs($this->admin)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('name="main-offline-enabled" content="1"', false);
    }

    public function test_online_sale_still_works_after_service_extraction(): void
    {
        // SaleService extraction ke baad online POS behaviour waisa hi rehna chahiye
        $this->actingAs($this->admin)
            ->post(route('sales.store'), [
                'customer_id' => $this->customer->id,
                'location_id' => $this->location->id,
                'type'        => 'retail',
                'paid_amount' => 150,
                'discount'    => 0,
                'items'       => [
                    ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame(200.0, (float) $sale->total_amount);
        $this->assertSame(50.0, (float) $sale->due_amount);
        $this->assertNull($sale->client_ref);
        $this->assertSame(8.0, $this->stockQty($this->product, $this->location));
    }
}
