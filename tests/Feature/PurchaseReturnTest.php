<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReturnTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Supplier $supplier;
    private Location $location;
    private Product $product;
    private Purchase $purchase;
    private PurchaseItem $purchaseItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Supplier',
            'phone' => '03001234567',
            'is_active' => true,
        ]);
        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Product',
            'sku' => 'TP-1',
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'category' => 'General',
            'is_active' => true,
        ]);

        // Purchase: 10 x Rs.100 = 1000, kuch pay nahi hua, due 1000
        $this->purchase = Purchase::create([
            'tenant_id' => $this->tenant->id,
            'purchase_no' => 'PUR-TEST-1',
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today(),
            'items_summary' => '10pcs Test Product',
            'total_amount' => 1000,
            'paid_amount' => 0,
            'due_amount' => 1000,
            'status' => 'unpaid',
            'created_by' => $this->admin->id,
        ]);
        $this->purchaseItem = PurchaseItem::create([
            'purchase_id' => $this->purchase->id,
            'product_name' => 'Test Product',
            'quantity' => 10,
            'unit' => 'pcs',
            'unit_price' => 100,
            'total' => 1000,
        ]);

        Stock::create([
            'tenant_id' => $this->tenant->id,
            'location_id' => $this->location->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
        ]);
    }

    private function createReturn(float $qty = 4): PurchaseReturn
    {
        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $this->purchase->id,
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => $qty],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect();

        return PurchaseReturn::latest('id')->firstOrFail();
    }

    private function stockQty(): float
    {
        return (float) Stock::where('location_id', $this->location->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    public function test_store_decreases_stock_and_supplier_due(): void
    {
        $return = $this->createReturn(4);

        $this->assertEquals(6, $this->stockQty());
        $this->assertEquals(400, (float) $return->total_amount);
        $this->assertEquals(600, (float) $this->purchase->fresh()->due_amount);
        $this->assertEquals('partial', $this->purchase->fresh()->status);
        $this->assertEquals(600, $this->supplier->fresh()->totalDue());
        $this->assertEquals(400, $this->supplier->fresh()->totalReturned());
    }

    public function test_over_return_is_blocked(): void
    {
        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $this->purchase->id,
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => 11],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertSessionHasErrors('items');

        $this->assertEquals(10, $this->stockQty());
        $this->assertEquals(1000, (float) $this->purchase->fresh()->due_amount);
        $this->assertEquals(0, PurchaseReturn::count());
    }

    public function test_return_blocked_when_stock_insufficient(): void
    {
        Stock::where('product_id', $this->product->id)->update(['quantity' => 2]);

        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $this->purchase->id,
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => 5],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertSessionHasErrors('items');

        $this->assertEquals(2, $this->stockQty());
        $this->assertEquals(0, PurchaseReturn::count());
    }

    public function test_edit_return_recalculates_stock_and_due(): void
    {
        $return = $this->createReturn(4);
        $this->assertEquals(6, $this->stockQty());

        $this->actingAs($this->admin)->put(route('purchase-returns.update', $return), [
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => 7],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect(route('purchase-returns.show', $return));

        $this->assertEquals(3, $this->stockQty());
        $this->assertEquals(300, (float) $this->purchase->fresh()->due_amount);

        $this->actingAs($this->admin)->put(route('purchase-returns.update', $return), [
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => 2],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect(route('purchase-returns.show', $return));

        $this->assertEquals(8, $this->stockQty());
        $this->assertEquals(800, (float) $this->purchase->fresh()->due_amount);
    }

    public function test_delete_return_restores_stock_and_due(): void
    {
        $return = $this->createReturn(4);

        $this->actingAs($this->admin)
            ->delete(route('purchase-returns.destroy', $return))
            ->assertRedirect(route('purchase-returns.index'));

        $this->assertEquals(10, $this->stockQty());
        $this->assertEquals(1000, (float) $this->purchase->fresh()->due_amount);
        $this->assertEquals('unpaid', $this->purchase->fresh()->status);
        $this->assertEquals(0, PurchaseReturn::count());
    }

    public function test_full_return_marks_purchase_returned(): void
    {
        $this->createReturn(10);

        $this->assertEquals(0, $this->stockQty());
        $this->assertEquals(0, (float) $this->purchase->fresh()->due_amount);
        $this->assertEquals('returned', $this->purchase->fresh()->status);
    }

    public function test_unmatched_product_return_adjusts_due_without_stock(): void
    {
        $item2 = PurchaseItem::create([
            'purchase_id' => $this->purchase->id,
            'product_name' => 'Unknown Item XYZ',
            'quantity' => 5,
            'unit' => 'pcs',
            'unit_price' => 50,
            'total' => 250,
        ]);
        $this->purchase->update(['total_amount' => 1250, 'due_amount' => 1250]);

        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $this->purchase->id,
            'location_id' => $this->location->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $item2->id, 'quantity' => 5],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect();

        $return = PurchaseReturn::latest('id')->firstOrFail();
        $this->assertNull($return->items->first()->product_id);
        $this->assertEquals(1000, (float) $this->purchase->fresh()->due_amount);
        $this->assertEquals(10, $this->stockQty());
    }

    public function test_cross_tenant_access_is_blocked(): void
    {
        $return = $this->createReturn(4);

        $otherTenant = $this->makeTenant('other-tenant');
        $otherAdmin = $this->makeTenantUser($otherTenant);

        $this->actingAs($otherAdmin)
            ->get(route('purchase-returns.show', $return))
            ->assertNotFound();

        $this->actingAs($otherAdmin)->post(route('purchase-returns.store'), [
            'purchase_id' => $this->purchase->id,
            'return_date' => today()->toDateString(),
            'items' => [
                ['purchase_item_id' => $this->purchaseItem->id, 'quantity' => 1],
            ],
            'refund_method' => 'due_adjustment',
        ])->assertNotFound();
    }

    public function test_permission_gating(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);
        $user->givePermissionTo('view purchases');

        $this->actingAs($user)
            ->get(route('purchase-returns.index'))
            ->assertForbidden();

        $user->givePermissionTo('view purchase returns');

        $this->actingAs($user)
            ->get(route('purchase-returns.index'))
            ->assertOk();
    }

    public function test_pages_render_for_admin(): void
    {
        $return = $this->createReturn(4);

        $this->actingAs($this->admin)->get(route('purchase-returns.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('purchase-returns.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('purchase-returns.create', ['purchase_id' => $this->purchase->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('purchase-returns.show', $return))->assertOk();
        $this->actingAs($this->admin)->get(route('purchase-returns.edit', $return))->assertOk();
    }

    public function test_purchase_edit_blocked_when_returns_exist(): void
    {
        $this->createReturn(4);

        $this->actingAs($this->admin)
            ->get(route('purchases.edit', $this->purchase))
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
