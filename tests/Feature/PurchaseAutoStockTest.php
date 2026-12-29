<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Purchase automatic stock: product dropdown se select, save par
 * Main Warehouse stock plus. Edit net delta guard ke sath, delete
 * reverse, purani purchase par double nahi, return Main Warehouse se.
 */
class PurchaseAutoStockTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Supplier $supplier;
    private Location $main;
    private Location $other;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Auto Supplier', 'is_active' => true,
        ]);
        $this->main = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse',
            'type' => 'warehouse', 'is_active' => true,
        ]);
        $this->other = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Old Shop',
            'type' => 'shop', 'is_active' => true,
        ]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Auto Product',
            'sku' => 'AP-1', 'unit' => 'pcs', 'wholesale_unit' => 'box',
            'category' => 'General', 'is_active' => true,
        ]);
    }

    private function setStock(Location $location, float $qty): void
    {
        Stock::updateOrCreate(
            ['location_id' => $location->id, 'product_id' => $this->product->id],
            ['tenant_id' => $this->tenant->id, 'quantity' => $qty]
        );
    }

    private function stockQty(Location $location): float
    {
        return (float) Stock::where('location_id', $location->id)
            ->where('product_id', $this->product->id)->value('quantity');
    }

    private function createPurchase(float $qty = 50, float $price = 100): Purchase
    {
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => $qty, 'unit' => 'pcs', 'unit_price' => $price,
            ]],
        ])->assertRedirect(route('purchases.index'));

        return Purchase::latest('id')->firstOrFail();
    }

    public function test_purchase_save_plus_stock_in_main_warehouse(): void
    {
        $this->setStock($this->main, 100);

        // Create page par product dropdown hai
        $this->actingAs($this->admin)->get(route('purchases.create'))
            ->assertOk()->assertSee('Product select karein')->assertSee('Auto Product')
            ->assertSee('Main Warehouse');

        $purchase = $this->createPurchase(50);

        // 100 + 50 = 150 automatic, manual stock nahi dala
        $this->assertSame(150.0, $this->stockQty($this->main));
        $this->assertTrue((bool) $purchase->stock_applied);
        $this->assertSame($this->product->id, (int) $purchase->items()->first()->product_id);
        $this->assertSame('Auto Product', $purchase->items()->first()->product_name);
        $this->assertDatabaseHas('stock_movements', [
            'to_location_id' => $this->main->id, 'product_id' => $this->product->id,
            'type' => 'purchase', 'reference_id' => $purchase->id,
        ]);
        $this->assertSame(1, StockMovement::where('type', 'purchase')->count());
    }

    public function test_edit_net_delta_guard_and_delete_reverse(): void
    {
        $this->setStock($this->main, 0);
        $purchase = $this->createPurchase(10);
        $this->assertSame(10.0, $this->stockQty($this->main));

        // Edit 10 -> 15: sirf +5, double nahi
        $this->actingAs($this->admin)->put(route('purchases.update', $purchase), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => 'Auto Product',
                'quantity' => 15, 'unit' => 'pcs', 'unit_price' => 100,
            ]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(15.0, $this->stockQty($this->main));

        // Maal bik gaya, stock sirf 3 — edit 15 -> 5 guard se rukega
        $this->setStock($this->main, 3);
        $this->actingAs($this->admin)->put(route('purchases.update', $purchase), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => 'Auto Product',
                'quantity' => 5, 'unit' => 'pcs', 'unit_price' => 100,
            ]],
        ])->assertSessionHasErrors('items');
        $this->assertSame(3.0, $this->stockQty($this->main));
        $this->assertEquals(1500, (float) $purchase->fresh()->total_amount);

        // Delete: stock wapas kam (20 - 15)
        $this->setStock($this->main, 20);
        $this->actingAs($this->admin)->delete(route('purchases.destroy', $purchase))
            ->assertRedirect(route('purchases.index'));
        $this->assertSame(5.0, $this->stockQty($this->main));
        $this->assertSame(0, Purchase::count());
    }

    public function test_old_purchase_edit_and_delete_do_not_double_stock(): void
    {
        // Purana system: stock manual 100 dala hua, purchase stock_applied false
        $this->setStock($this->main, 100);
        $old = Purchase::create([
            'tenant_id' => $this->tenant->id, 'purchase_no' => 'PUR-OLD-1',
            'supplier_id' => $this->supplier->id, 'purchase_date' => today(),
            'items_summary' => '50pcs Auto Product', 'total_amount' => 5000,
            'paid_amount' => 0, 'due_amount' => 5000, 'status' => 'unpaid',
            'stock_applied' => false, 'created_by' => $this->admin->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $old->id, 'product_name' => 'Auto Product',
            'quantity' => 50, 'unit' => 'pcs', 'unit_price' => 100, 'total' => 5000,
        ]);

        // Edit par product select karne se bhi stock dobara plus nahi hoga
        $this->actingAs($this->admin)->put(route('purchases.update', $old), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => 'Auto Product',
                'quantity' => 60, 'unit' => 'pcs', 'unit_price' => 100,
            ]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(100.0, $this->stockQty($this->main));

        // Delete par bhi manual stock waisa hi rahega
        $this->actingAs($this->admin)->delete(route('purchases.destroy', $old))
            ->assertRedirect(route('purchases.index'));
        $this->assertSame(100.0, $this->stockQty($this->main));
    }

    public function test_purchase_return_always_from_main_warehouse(): void
    {
        $this->setStock($this->main, 20);
        $this->setStock($this->other, 50);
        $purchase = $this->createPurchase(10);
        $this->assertSame(30.0, $this->stockQty($this->main));

        // Doosri location bhejne par bhi return Main Warehouse se hoga
        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $purchase->id,
            'location_id' => $this->other->id,
            'return_date' => today()->toDateString(),
            'items' => [['purchase_item_id' => $purchase->items()->first()->id, 'quantity' => 5]],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect();

        $this->assertSame(25.0, $this->stockQty($this->main));
        $this->assertSame(50.0, $this->stockQty($this->other));
        $this->assertSame($this->main->id, (int) PurchaseReturn::latest('id')->firstOrFail()->location_id);
    }
}
