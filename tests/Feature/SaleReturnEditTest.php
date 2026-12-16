<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleReturnEditTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Customer $customer;
    private Location $location;
    private Product $product;
    private Sale $sale;
    private SaleItem $saleItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Customer',
            'type' => 'retail',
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

        // Sale: 10 x Rs.100 = 1000, counter par 400 mila, baqaya 600
        $this->sale = Sale::create([
            'tenant_id' => $this->tenant->id,
            'invoice_no' => 'INV-TEST-1',
            'customer_id' => $this->customer->id,
            'location_id' => $this->location->id,
            'type' => 'retail',
            'total_amount' => 1000,
            'paid_amount' => 400,
            'due_amount' => 600,
            'created_by' => $this->admin->id,
        ]);
        $this->saleItem = SaleItem::create([
            'sale_id' => $this->sale->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit' => 'pcs',
            'unit_price' => 100,
            'total' => 1000,
        ]);

        // Sale ke baad stock 40 bacha
        Stock::create([
            'tenant_id' => $this->tenant->id,
            'location_id' => $this->location->id,
            'product_id' => $this->product->id,
            'quantity' => 40,
        ]);
    }

    private function createReturn(float $qty = 3): SaleReturn
    {
        $this->actingAs($this->admin)->post(route('sale-returns.store'), [
            'sale_id' => $this->sale->id,
            'items' => [
                ['sale_item_id' => $this->saleItem->id, 'quantity' => $qty],
            ],
            'refund_method' => 'udhaar',
        ])->assertRedirect(route('sale-returns.index'));

        return SaleReturn::latest('id')->firstOrFail();
    }

    private function stockQty(): float
    {
        return (float) Stock::where('location_id', $this->location->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    public function test_edit_return_adjusts_stock_and_baqaya(): void
    {
        $return = $this->createReturn(3);

        $this->assertEquals(43, $this->stockQty());
        $this->assertEquals(300, (float) $this->sale->fresh()->due_amount);

        $this->actingAs($this->admin)->put(route('sale-returns.update', $return), [
            'items' => [
                ['sale_item_id' => $this->saleItem->id, 'quantity' => 5],
            ],
            'refund_method' => 'udhaar',
        ])->assertRedirect(route('sale-returns.show', $return));

        $this->assertEquals(45, $this->stockQty());
        $this->assertEquals(100, (float) $this->sale->fresh()->due_amount);
        $this->assertEquals(500, (float) $return->fresh()->total_return_amount);
    }

    public function test_edit_return_downwards_restores_stock_and_baqaya(): void
    {
        $return = $this->createReturn(5);

        $this->assertEquals(45, $this->stockQty());
        $this->assertEquals(100, (float) $this->sale->fresh()->due_amount);

        $this->actingAs($this->admin)->put(route('sale-returns.update', $return), [
            'items' => [
                ['sale_item_id' => $this->saleItem->id, 'quantity' => 2],
            ],
            'refund_method' => 'cash',
        ])->assertRedirect(route('sale-returns.show', $return));

        $this->assertEquals(42, $this->stockQty());
        $this->assertEquals(400, (float) $this->sale->fresh()->due_amount);
        $this->assertEquals(200, (float) $return->fresh()->total_return_amount);
    }

    public function test_edit_return_beyond_sold_quantity_is_blocked(): void
    {
        $return = $this->createReturn(3);

        $this->actingAs($this->admin)->put(route('sale-returns.update', $return), [
            'items' => [
                ['sale_item_id' => $this->saleItem->id, 'quantity' => 11],
            ],
            'refund_method' => 'udhaar',
        ])->assertSessionHasErrors('items');

        $this->assertEquals(43, $this->stockQty());
        $this->assertEquals(300, (float) $this->sale->fresh()->due_amount);
    }

    public function test_delete_return_restores_pre_return_state(): void
    {
        $return = $this->createReturn(3);

        $this->actingAs($this->admin)
            ->delete(route('sale-returns.destroy', $return))
            ->assertRedirect(route('sale-returns.index'));

        $this->assertEquals(40, $this->stockQty());
        $this->assertEquals(600, (float) $this->sale->fresh()->due_amount);
        $this->assertDatabaseMissing('sale_returns', ['id' => $return->id]);
        $this->assertDatabaseMissing('sale_return_items', ['sale_return_id' => $return->id]);
    }

    public function test_driver_cannot_edit_another_drivers_return(): void
    {
        $otherDriver = $this->makeTenantUser($this->tenant, 'Driver');
        $this->sale->update(['driver_id' => $otherDriver->id]);

        $return = $this->createReturn(3);

        $driver = $this->makeTenantUser($this->tenant, 'Driver');

        $this->actingAs($driver)->put(route('sale-returns.update', $return), [
            'items' => [
                ['sale_item_id' => $this->saleItem->id, 'quantity' => 5],
            ],
            'refund_method' => 'udhaar',
        ])->assertForbidden();

        $this->actingAs($driver)
            ->delete(route('sale-returns.destroy', $return))
            ->assertForbidden();
    }
}
