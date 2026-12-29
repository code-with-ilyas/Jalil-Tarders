<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\OfflineSyncReview;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Main-system Offline Phase 2 backend tests.
 *
 * Scope: Purchases, Sale Returns, Stock Assignments/Returns, Suppliers
 * offline + driver stock return offline queue.
 *
 * Policies under test:
 *  - Purchase stock Main Warehouse mein automatic plus karti hai;
 *    cost_price naam-match se update hoti hai;
 *    supplier due Purchase::recalculate() se banta hai.
 *  - Sale return excess cap hota hai, zyada hissa Admin Review (return_excess).
 *  - Assignment partial: jitna available (quantity − reserved) utna assign,
 *    kami Admin Review (assignment_short).
 *  - Stock return excess cap + Admin Review (stock_return_excess).
 *  - Stock adjustment manual_out cap + Admin Review (adjustment_short).
 *  - Har op client_ref se dedupe hota hai; temp supplier/sale/assignment
 *    refs usi batch mein resolve hote hain.
 */
class MainOfflinePhase2Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $warehouse;
    private Location $vehicleLocation;
    private Vehicle $vehicle;
    private Product $product;
    private Customer $customer;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin  = $this->makeTenantUser($this->tenant);

        $this->warehouse = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);
        $this->vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Vehicle 1 Stock',
            'type'      => 'vehicle',
            'is_active' => true,
        ]);
        $this->vehicle = Vehicle::create([
            'tenant_id'    => $this->tenant->id,
            'name'         => 'Truck 1',
            'plate_number' => 'ABC-123',
            'location_id'  => $this->vehicleLocation->id,
            'is_active'    => true,
        ]);

        $this->product = $this->makeProduct('Test Product', 100, 55);
        $this->setStock($this->product, $this->warehouse, 20, 0);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Test Customer',
            'type'      => 'retail',
            'phone'     => '03001234567',
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Test Supplier',
            'phone'     => '03219876543',
            'is_active' => true,
        ]);

        $this->enableOffline();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function makeProduct(string $name, float $retail, ?float $cost = null): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => 'SKU-' . uniqid(),
            'unit'           => 'pcs',
            'wholesale_unit' => 'carton',
            'cost_price'     => $cost,
            'is_active'      => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => $retail]);
        $product->prices()->create(['type' => 'wholesale', 'price' => $retail]);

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

    private function makeSaleWithItem(float $qty = 10, float $price = 100, float $paid = 400): array
    {
        $total = $qty * $price;
        $sale = Sale::create([
            'tenant_id'    => $this->tenant->id,
            'invoice_no'   => 'INV-P2-' . uniqid(),
            'customer_id'  => $this->customer->id,
            'location_id'  => $this->warehouse->id,
            'type'         => 'retail',
            'total_amount' => $total,
            'paid_amount'  => $paid,
            'due_amount'   => $total - $paid,
            'created_by'   => $this->admin->id,
        ]);
        $item = SaleItem::create([
            'sale_id'    => $sale->id,
            'product_id' => $this->product->id,
            'quantity'   => $qty,
            'unit'       => 'pcs',
            'unit_price' => $price,
            'total'      => $total,
        ]);

        return [$sale, $item];
    }

    private function makeAssignment(float $qty = 8): StockAssignment
    {
        $assignment = StockAssignment::create([
            'tenant_id'        => $this->tenant->id,
            'assignment_no'    => 'SA-P2-' . uniqid(),
            'from_location_id' => $this->warehouse->id,
            'to_location_id'   => $this->vehicleLocation->id,
            'vehicle_id'       => $this->vehicle->id,
            'assignment_date'  => today()->toDateString(),
            'status'           => 'completed',
            'created_by'       => $this->admin->id,
        ]);
        $assignment->items()->create([
            'product_id'        => $this->product->id,
            'quantity'          => $qty,
            'returned_quantity' => 0,
        ]);
        $this->setStock($this->product, $this->vehicleLocation, $qty, 0);

        return $assignment->fresh();
    }

    // ── Bootstrap Phase 2 ────────────────────────────────────────────────

    public function test_bootstrap_includes_phase2_snapshot_data(): void
    {
        [$sale] = $this->makeSaleWithItem();
        $assignment = $this->makeAssignment();

        $response = $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('snapshot_version', 4);

        $data = $response->json();

        $this->assertSame($this->supplier->id, $data['suppliers'][0]['id']);
        $this->assertSame($sale->id, $data['recent_sales'][0]['id']);
        $this->assertSame(10.0, (float) $data['recent_sales'][0]['items'][0]['returnable_qty']);
        $this->assertSame($this->vehicle->id, $data['vehicles'][0]['id']);
        $this->assertSame($assignment->id, $data['assignments'][0]['id']);
        $this->assertSame(8.0, (float) $data['assignments'][0]['items'][0]['returnable']);
        $this->assertTrue($data['user']['can']['create_purchase']);
        $this->assertTrue($data['user']['can']['create_sale_return']);
        $this->assertTrue($data['user']['can']['create_assignment']);
        $this->assertTrue($data['user']['can']['stock_adjustment']);
        // Cost price snapshot mein kabhi nahi jana chahiye
        $this->assertArrayNotHasKey('cost_price', $data['products'][0]);
    }

    public function test_phase2_ops_blocked_when_toggles_off(): void
    {
        $this->enableOffline(global: false, tenantModule: true);

        $this->sync([$this->op('purchase', 'ref-off1', [
            'supplier_id' => $this->supplier->id,
            'items'       => [['product_name' => 'Test Product', 'quantity' => 5, 'unit_price' => 60]],
        ])])->assertStatus(403);

        $this->assertSame(0, Purchase::count());
    }

    // ── Supplier + Purchase ──────────────────────────────────────────────

    public function test_supplier_sync_dedupes_by_phone_and_name(): void
    {
        // Phone match → duplicate, temp map purane supplier par
        $this->sync([$this->op('supplier', 'ref-sup1', [
            'temp_id' => 'tmp_sup1',
            'name'    => 'Doosra Naam',
            'phone'   => '03219876543',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('results.0.server_id', $this->supplier->id)
            ->assertJsonPath('temp_id_map.tmp_sup1', $this->supplier->id);

        $this->assertSame(1, Supplier::count());

        // Phone na ho to normalized name match
        $this->sync([$this->op('supplier', 'ref-sup2', [
            'temp_id' => 'tmp_sup2',
            'name'    => '  test   SUPPLIER ',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, Supplier::count());

        // Naya supplier banta hai
        $this->sync([$this->op('supplier', 'ref-sup3', [
            'temp_id' => 'tmp_sup3',
            'name'    => 'Naya Supplier',
            'phone'   => '03331112223',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced');

        $this->assertSame(2, Supplier::count());
    }

    public function test_purchase_sync_creates_purchase_updates_cost_and_due(): void
    {
        $this->sync([$this->op('purchase', 'ref-pur1', [
            'supplier_id' => $this->supplier->id,
            'items'       => [
                ['product_name' => 'Test Product', 'quantity' => 10, 'unit' => 'pcs', 'unit_price' => 62],
                ['product_name' => 'Unknown Item', 'quantity' => 2, 'unit_price' => 50],
            ],
            'paid_amount' => 200,
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.total_amount', 720)
            ->assertJsonPath('results.0.paid_amount', 200)
            ->assertJsonPath('results.0.due_amount', 520);

        $purchase = Purchase::first();
        $this->assertSame(2, $purchase->items()->count());
        $this->assertSame(1, $purchase->payments()->count());
        // Cost price naam-match se latest unit price par update
        $this->assertSame(62.0, (float) $this->product->fresh()->cost_price);
        // Purchase stock Main Warehouse mein automatic plus hoti hai (20 + 10);
        // Unknown Item ka product match nahi, us ka stock plus nahi hota
        $this->assertSame(30.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(520.0, $this->supplier->fresh()->totalDue());

        // Duplicate client_ref → doosri purchase nahi
        $this->sync([$this->op('purchase', 'ref-pur1', [
            'supplier_id' => $this->supplier->id,
            'items'       => [['product_name' => 'Test Product', 'quantity' => 1, 'unit_price' => 62]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, Purchase::count());
    }

    public function test_temp_supplier_resolves_queued_purchase_in_same_batch(): void
    {
        $this->sync([
            $this->op('supplier', 'ref-sup9', [
                'temp_id' => 'tmp_sup9',
                'name'    => 'Batch Supplier',
                'phone'   => '03445556667',
            ]),
            $this->op('purchase', 'ref-pur9', [
                'temp_supplier_id' => 'tmp_sup9',
                'items'            => [['product_name' => 'Test Product', 'quantity' => 3, 'unit_price' => 70]],
            ]),
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced');

        $supplier = Supplier::where('phone', '03445556667')->first();
        $this->assertNotNull($supplier);
        $this->assertSame($supplier->id, Purchase::first()->supplier_id);
        $this->assertSame(210.0, $supplier->totalDue());
    }

    public function test_purchase_payment_sync_reduces_due_and_dedupes(): void
    {
        $this->sync([$this->op('purchase', 'ref-pur2', [
            'supplier_id' => $this->supplier->id,
            'items'       => [['product_name' => 'Test Product', 'quantity' => 10, 'unit_price' => 100]],
        ])])->assertOk();

        $purchase = Purchase::first();
        $this->assertSame(1000.0, (float) $purchase->due_amount);

        // Payment usi batch ke bahir, purchase_client_ref se bhi resolve honi chahiye
        $this->sync([$this->op('purchase_payment', 'ref-pp1', [
            'purchase_client_ref' => 'ref-pur2',
            'amount'              => 400,
            'payment_method'      => 'bank',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.supplier_due', 600);

        $this->assertSame(600.0, (float) $purchase->fresh()->due_amount);
        $this->assertSame('partial', $purchase->fresh()->status);

        // Duplicate payment nahi banti
        $this->sync([$this->op('purchase_payment', 'ref-pp1', [
            'purchase_id' => $purchase->id,
            'amount'      => 400,
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, PurchasePayment::count());

        // Due se zyada payment advance mein jati hai, due 0 floor
        $this->sync([$this->op('purchase_payment', 'ref-pp2', [
            'purchase_id' => $purchase->id,
            'amount'      => 800,
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.advance', 200)
            ->assertJsonPath('results.0.supplier_due', 0);

        $this->assertSame(0.0, (float) $purchase->fresh()->due_amount);
        $this->assertSame('paid', $purchase->fresh()->status);
    }

    // ── Sale Return ──────────────────────────────────────────────────────

    public function test_sale_return_sync_restores_stock_and_reduces_baqaya(): void
    {
        [$sale, $item] = $this->makeSaleWithItem(qty: 10, price: 100, paid: 400);

        $this->sync([$this->op('sale_return', 'ref-sr1', [
            'sale_id'       => $sale->id,
            'items'         => [['sale_item_id' => $item->id, 'quantity' => 3]],
            'refund_method' => 'udhaar',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.total_amount', 300)
            ->assertJsonPath('results.0.sale_due', 300);

        $this->assertSame(23.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(300.0, (float) $sale->fresh()->due_amount);
        $this->assertSame(1, SaleReturn::count());
        $this->assertSame(0, OfflineSyncReview::count());

        // Duplicate return nahi banta
        $this->sync([$this->op('sale_return', 'ref-sr1', [
            'sale_id' => $sale->id,
            'items'   => [['sale_item_id' => $item->id, 'quantity' => 3]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, SaleReturn::count());
        $this->assertSame(23.0, $this->stockQty($this->product, $this->warehouse));
    }

    public function test_sale_return_excess_caps_and_creates_review(): void
    {
        [$sale, $item] = $this->makeSaleWithItem(qty: 10, price: 100, paid: 400);

        // 12 return manga, returnable sirf 10 hai
        $this->sync([$this->op('sale_return', 'ref-sr2', [
            'sale_id' => $sale->id,
            'items'   => [['sale_item_id' => $item->id, 'quantity' => 12]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('results.0.total_amount', 1000)
            ->assertJsonPath('results.0.excesses.0.shortfall_qty', 2);

        $this->assertSame(30.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(0.0, (float) $sale->fresh()->due_amount);

        $review = OfflineSyncReview::first();
        $this->assertSame(OfflineSyncReview::TYPE_RETURN_EXCESS, $review->type);
        $this->assertSame(12.0, (float) $review->requested_qty);
        $this->assertSame(10.0, (float) $review->available_qty);
        $this->assertSame(2.0, (float) $review->shortfall_qty);
        $this->assertSame($sale->id, $review->sale_id);

        // Resolve: zyada maal stock mein qabool (2 aur add)
        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review), ['note' => 'Maal godam aa gaya'])
            ->assertRedirect();

        $this->assertSame(32.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->fresh()->status);
    }

    public function test_sale_return_against_offline_queued_sale_same_batch(): void
    {
        $this->sync([
            $this->op('sale', 'ref-sale9', [
                'customer_id' => $this->customer->id,
                'location_id' => $this->warehouse->id,
                'type'        => 'retail',
                'paid_amount' => 0,
                'discount'    => 0,
                'items'       => [['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 100]],
            ]),
            $this->op('sale_return', 'ref-sr9', [
                'sale_client_ref' => 'ref-sale9',
                'items'           => [['product_id' => $this->product->id, 'quantity' => 2]],
            ]),
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.1.status', 'synced')
            ->assertJsonPath('results.1.total_amount', 200);

        // Stock: 20 − 5 (sale) + 2 (return) = 17
        $this->assertSame(17.0, $this->stockQty($this->product, $this->warehouse));
        $sale = Sale::first();
        $this->assertSame(300.0, (float) $sale->due_amount);
    }

    // ── Stock Assignment ─────────────────────────────────────────────────

    public function test_stock_assignment_sync_moves_stock(): void
    {
        $this->sync([$this->op('stock_assignment', 'ref-sa1', [
            'from_location_id' => $this->warehouse->id,
            'vehicle_id'       => $this->vehicle->id,
            'items'            => [['product_id' => $this->product->id, 'quantity' => 6]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.moved_total', 6);

        $this->assertSame(14.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(6.0, $this->stockQty($this->product, $this->vehicleLocation));
        $this->assertSame(1, StockAssignment::count());

        // Duplicate assignment nahi banti
        $this->sync([$this->op('stock_assignment', 'ref-sa1', [
            'from_location_id' => $this->warehouse->id,
            'vehicle_id'       => $this->vehicle->id,
            'items'            => [['product_id' => $this->product->id, 'quantity' => 6]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(14.0, $this->stockQty($this->product, $this->warehouse));
    }

    public function test_stock_assignment_shortfall_partial_and_review(): void
    {
        // Warehouse 20, reserved 5 → available 15; manga 18
        $this->setStock($this->product, $this->warehouse, 20, 5);

        $this->sync([$this->op('stock_assignment', 'ref-sa2', [
            'from_location_id' => $this->warehouse->id,
            'vehicle_id'       => $this->vehicle->id,
            'items'            => [['product_id' => $this->product->id, 'quantity' => 18]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('results.0.moved_total', 15)
            ->assertJsonPath('results.0.shortfalls.0.shortfall_qty', 3);

        $this->assertSame(5.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(15.0, $this->stockQty($this->product, $this->vehicleLocation));

        $review = OfflineSyncReview::first();
        $this->assertSame(OfflineSyncReview::TYPE_ASSIGNMENT_SHORT, $review->type);
        $this->assertSame(StockAssignment::class, $review->reference_type);

        // Resolve: warehouse stock mein shortfall add
        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review), [])
            ->assertRedirect();

        $this->assertSame(8.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->fresh()->status);
    }

    // ── Stock Return ─────────────────────────────────────────────────────

    public function test_stock_return_sync_moves_stock_back_and_dedupes(): void
    {
        $assignment = $this->makeAssignment(qty: 8);
        $item = $assignment->items->first();

        $this->sync([$this->op('stock_return', 'ref-st1', [
            'assignment_id' => $assignment->id,
            'items'         => [['assignment_item_id' => $item->id, 'quantity' => 3]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.moved_total', 3);

        $this->assertSame(23.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(5.0, $this->stockQty($this->product, $this->vehicleLocation));
        $this->assertSame('partial_returned', $assignment->fresh()->status);
        $this->assertSame(3.0, (float) $item->fresh()->returned_quantity);

        // Duplicate return dobara move nahi karta
        $this->sync([$this->op('stock_return', 'ref-st1', [
            'assignment_id' => $assignment->id,
            'items'         => [['assignment_item_id' => $item->id, 'quantity' => 3]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(23.0, $this->stockQty($this->product, $this->warehouse));
    }

    public function test_stock_return_excess_caps_and_review_resolve_moves_rest(): void
    {
        $assignment = $this->makeAssignment(qty: 8);
        $item = $assignment->items->first();

        // Book remaining 8, manga 11 → 8 move, 3 excess review
        $this->sync([$this->op('stock_return', 'ref-st2', [
            'assignment_id' => $assignment->id,
            'items'         => [['assignment_item_id' => $item->id, 'quantity' => 11]],
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('results.0.moved_total', 8)
            ->assertJsonPath('results.0.excesses.0.shortfall_qty', 3);

        $this->assertSame(28.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(0.0, $this->stockQty($this->product, $this->vehicleLocation));

        $review = OfflineSyncReview::first();
        $this->assertSame(OfflineSyncReview::TYPE_STOCK_RETURN_EXCESS, $review->type);

        // Gaari par asal mein 2 aur paray mil gaye (book se zyada) — resolve unhein le aata hai
        $this->setStock($this->product, $this->vehicleLocation, 2, 0);

        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review), ['note' => 'Gaari check ki, 2 aur mil gaye'])
            ->assertRedirect();

        $this->assertSame(30.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(0.0, $this->stockQty($this->product, $this->vehicleLocation));
        $this->assertSame(10.0, (float) $item->fresh()->returned_quantity);
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->fresh()->status);
    }

    // ── Stock Adjustment ─────────────────────────────────────────────────

    public function test_stock_adjustment_sync_and_manual_out_cap(): void
    {
        $this->sync([$this->op('stock_adjustment', 'ref-ad1', [
            'location_id' => $this->warehouse->id,
            'product_id'  => $this->product->id,
            'type'        => 'manual_in',
            'quantity'    => 5,
            'notes'       => 'Godam count',
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.current_stock', 25);

        $this->assertSame(25.0, $this->stockQty($this->product, $this->warehouse));

        // manual_out stock (25) se zyada → cap 25, farq 5 review
        $this->sync([$this->op('stock_adjustment', 'ref-ad2', [
            'location_id' => $this->warehouse->id,
            'product_id'  => $this->product->id,
            'type'        => 'manual_out',
            'quantity'    => 30,
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('results.0.applied_qty', 25)
            ->assertJsonPath('results.0.current_stock', 0);

        $review = OfflineSyncReview::first();
        $this->assertSame(OfflineSyncReview::TYPE_ADJUSTMENT_SHORT, $review->type);
        $this->assertSame(5.0, (float) $review->shortfall_qty);

        // Resolve adjustment_short par stock change nahi karta
        $this->actingAs($this->admin)
            ->post(route('offline-reviews.resolve', $review), ['note' => 'Count confirm hai'])
            ->assertRedirect();

        $this->assertSame(0.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(OfflineSyncReview::STATUS_RESOLVED, $review->fresh()->status);

        // Duplicate adjustment nahi lagta
        $this->sync([$this->op('stock_adjustment', 'ref-ad1', [
            'location_id' => $this->warehouse->id,
            'product_id'  => $this->product->id,
            'type'        => 'manual_in',
            'quantity'    => 5,
        ])])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(0.0, $this->stockQty($this->product, $this->warehouse));
    }

    // ── Cross-tenant + permissions ───────────────────────────────────────

    public function test_cross_tenant_phase2_records_are_rejected(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');
        $otherSupplier = Supplier::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other Supplier',
            'is_active' => true,
        ]);
        $otherVehicle = Vehicle::create([
            'tenant_id'    => $otherTenant->id,
            'name'         => 'Other Truck',
            'plate_number' => 'XYZ-999',
            'location_id'  => $this->vehicleLocation->id,
            'is_active'    => true,
        ]);
        $otherCustomer = Customer::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other Customer',
            'type'      => 'retail',
            'is_active' => true,
        ]);
        $otherSale = Sale::create([
            'tenant_id'    => $otherTenant->id,
            'invoice_no'   => 'INV-OTHER-1',
            'customer_id'  => $otherCustomer->id,
            'location_id'  => $this->warehouse->id,
            'type'         => 'retail',
            'total_amount' => 100,
            'paid_amount'  => 0,
            'due_amount'   => 100,
            'created_by'   => $this->admin->id,
        ]);

        $response = $this->sync([
            $this->op('purchase', 'ref-x1', [
                'supplier_id' => $otherSupplier->id,
                'items'       => [['product_name' => 'X', 'quantity' => 1, 'unit_price' => 10]],
            ]),
            $this->op('stock_assignment', 'ref-x2', [
                'from_location_id' => $this->warehouse->id,
                'vehicle_id'       => $otherVehicle->id,
                'items'            => [['product_id' => $this->product->id, 'quantity' => 1]],
            ]),
            $this->op('sale_return', 'ref-x3', [
                'sale_id' => $otherSale->id,
                'items'   => [['product_id' => $this->product->id, 'quantity' => 1]],
            ]),
        ])->assertOk();

        $this->assertSame('error', $response->json('results.0.status'));
        $this->assertSame('error', $response->json('results.1.status'));
        $this->assertSame('error', $response->json('results.2.status'));
        $this->assertSame(0, Purchase::count());
        $this->assertSame(0, StockAssignment::count());
        $this->assertSame(0, SaleReturn::count());
    }

    public function test_user_without_purchase_permission_cannot_sync_purchase(): void
    {
        $cashier = $this->makeTenantUser($this->tenant, 'Cashier');

        $this->sync([$this->op('purchase', 'ref-perm1', [
            'supplier_id' => $this->supplier->id,
            'items'       => [['product_name' => 'Test Product', 'quantity' => 1, 'unit_price' => 10]],
        ])], $cashier)->assertOk()
            ->assertJsonPath('results.0.status', 'error');

        $this->assertSame(0, Purchase::count());
    }

    // ── Driver stock return offline ──────────────────────────────────────

    public function test_driver_stock_return_op_syncs_and_excess_reviews(): void
    {
        SiteSetting::setDriverOfflineEnabled(true);

        $driver = $this->makeTenantUser($this->tenant, 'Driver');
        $this->vehicle->update(['driver_id' => $driver->id]);

        $assignment = $this->makeAssignment(qty: 8);
        $item = $assignment->items->first();

        $this->actingAs($driver)
            ->postJson(route('driver.offline.sync'), [
                'operations' => [[
                    'client_ref' => 'OFFRET-test1',
                    'kind'       => 'stock_return',
                    'payload'    => [
                        'assignment_id' => $assignment->id,
                        'items'         => [['assignment_item_id' => $item->id, 'product_id' => $this->product->id, 'quantity' => 5]],
                    ],
                ]],
            ])->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.moved_total', 5);

        $this->assertSame(25.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(3.0, $this->stockQty($this->product, $this->vehicleLocation));

        // Duplicate driver return dobara move nahi karta
        $this->actingAs($driver)
            ->postJson(route('driver.offline.sync'), [
                'operations' => [[
                    'client_ref' => 'OFFRET-test1',
                    'kind'       => 'stock_return',
                    'payload'    => [
                        'assignment_id' => $assignment->id,
                        'items'         => [['assignment_item_id' => $item->id, 'quantity' => 5]],
                    ],
                ]],
            ])->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        // Excess: remaining 3, manga 6 → 3 move + review
        $this->actingAs($driver)
            ->postJson(route('driver.offline.sync'), [
                'operations' => [[
                    'client_ref' => 'OFFRET-test2',
                    'kind'       => 'stock_return',
                    'payload'    => [
                        'assignment_id' => $assignment->id,
                        'items'         => [['assignment_item_id' => $item->id, 'quantity' => 6]],
                    ],
                ]],
            ])->assertOk()
            ->assertJsonPath('results.0.status', 'review')
            ->assertJsonPath('results.0.moved_total', 3);

        $this->assertSame(28.0, $this->stockQty($this->product, $this->warehouse));
        $review = OfflineSyncReview::first();
        $this->assertSame(OfflineSyncReview::TYPE_STOCK_RETURN_EXCESS, $review->type);
        $this->assertSame($assignment->id, $review->reference_id);
    }

    public function test_driver_stock_return_rejects_other_vehicle_assignment(): void
    {
        SiteSetting::setDriverOfflineEnabled(true);

        $driver = $this->makeTenantUser($this->tenant, 'Driver');
        // Driver ki apni gaari alag hai — assignment doosri gaari ki hai
        $driverVehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Vehicle 2 Stock',
            'type'      => 'vehicle',
            'is_active' => true,
        ]);
        Vehicle::create([
            'tenant_id'    => $this->tenant->id,
            'name'         => 'Truck 2',
            'plate_number' => 'DEF-456',
            'location_id'  => $driverVehicleLocation->id,
            'driver_id'    => $driver->id,
            'is_active'    => true,
        ]);
        $assignment = $this->makeAssignment(qty: 4);
        $item = $assignment->items->first();

        $this->actingAs($driver)
            ->postJson(route('driver.offline.sync'), [
                'operations' => [[
                    'client_ref' => 'OFFRET-x1',
                    'kind'       => 'stock_return',
                    'payload'    => [
                        'assignment_id' => $assignment->id,
                        'items'         => [['assignment_item_id' => $item->id, 'quantity' => 2]],
                    ],
                ]],
            ])->assertOk()
            ->assertJsonPath('results.0.status', 'error');

        $this->assertSame(20.0, $this->stockQty($this->product, $this->warehouse));
    }

    public function test_driver_bootstrap_includes_assignments(): void
    {
        SiteSetting::setDriverOfflineEnabled(true);

        $driver = $this->makeTenantUser($this->tenant, 'Driver');
        $this->vehicle->update(['driver_id' => $driver->id]);
        $assignment = $this->makeAssignment(qty: 8);

        $this->actingAs($driver)
            ->getJson(route('driver.offline.bootstrap'))
            ->assertOk()
            ->assertJsonPath('assignments.0.id', $assignment->id)
            ->assertJsonPath('assignments.0.items.0.returnable', 8);
    }

    // ── Online flows still work after service extraction ─────────────────

    public function test_online_purchase_and_assignment_still_work(): void
    {
        $this->actingAs($this->admin)
            ->post(route('purchases.store'), [
                'supplier_id'   => $this->supplier->id,
                'purchase_date' => today()->toDateString(),
                'items'         => [
                    ['product_name' => 'Test Product', 'quantity' => 4, 'unit' => 'pcs', 'unit_price' => 66],
                ],
            ])->assertRedirect(route('purchases.index'));

        $this->assertSame(66.0, (float) $this->product->fresh()->cost_price);
        $this->assertSame(264.0, (float) Purchase::first()->due_amount);

        $this->actingAs($this->admin)
            ->post(route('stock-assignments.store'), [
                'from_location_id' => $this->warehouse->id,
                'vehicle_id'       => $this->vehicle->id,
                'assignment_date'  => today()->toDateString(),
                'items'            => [
                    ['product_id' => $this->product->id, 'quantity' => 5],
                ],
            ])->assertRedirect(route('stock-assignments.index'));

        // Purchase ke 4 stock automatic plus, phir assignment ke 5 kam: 20 + 4 - 5
        $this->assertSame(19.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(5.0, $this->stockQty($this->product, $this->vehicleLocation));

        // Online assignment stock se zyada par error deta hai (strict)
        $this->actingAs($this->admin)
            ->post(route('stock-assignments.store'), [
                'from_location_id' => $this->warehouse->id,
                'vehicle_id'       => $this->vehicle->id,
                'assignment_date'  => today()->toDateString(),
                'items'            => [
                    ['product_id' => $this->product->id, 'quantity' => 999],
                ],
            ])->assertSessionHasErrors('items');

        $this->assertSame(19.0, $this->stockQty($this->product, $this->warehouse));
    }

    public function test_online_sale_return_still_strict(): void
    {
        [$sale, $item] = $this->makeSaleWithItem(qty: 10, price: 100, paid: 400);

        $this->actingAs($this->admin)
            ->post(route('sale-returns.store'), [
                'sale_id'       => $sale->id,
                'items'         => [['sale_item_id' => $item->id, 'quantity' => 4]],
                'refund_method' => 'udhaar',
            ])->assertRedirect(route('sale-returns.index'));

        $this->assertSame(24.0, $this->stockQty($this->product, $this->warehouse));
        $this->assertSame(200.0, (float) $sale->fresh()->due_amount);

        // Zyada quantity online par error (cap nahi hota)
        $this->actingAs($this->admin)
            ->post(route('sale-returns.store'), [
                'sale_id'       => $sale->id,
                'items'         => [['sale_item_id' => $item->id, 'quantity' => 99]],
                'refund_method' => 'cash',
            ])->assertSessionHasErrors('items');

        $this->assertSame(1, SaleReturn::count());
    }
}
