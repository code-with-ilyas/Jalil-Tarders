<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Carton conversion: stock hamesha base (pcs/kg) mein.
 * Purchase 10 carton (1 carton = 12 pcs) = 120 pcs, wholesale
 * 2 carton = 24 pcs kam, retail 5 pcs = 5 kam, baqi 91 pcs.
 * POS screen par wholesale + retail quantity dono information
 * ke liye hain, Sale Invoice print bilkul same hai.
 */
class CartonConversionTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Supplier $supplier;
    private Location $main;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Carton Supplier', 'is_active' => true,
        ]);
        $this->main = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse',
            'type' => 'warehouse', 'is_active' => true,
        ]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Carton Product',
            'sku' => 'CP-1', 'unit' => 'pcs', 'wholesale_unit' => 'carton',
            'unit_size' => 12, 'category' => 'General', 'is_active' => true,
        ]);
        $this->product->prices()->create(['type' => 'retail', 'price' => 150]);
        $this->product->prices()->create(['type' => 'wholesale', 'price' => 1400]);
    }

    private function stockQty(?Location $location = null): float
    {
        return (float) Stock::where('location_id', ($location ?? $this->main)->id)
            ->where('product_id', $this->product->id)->value('quantity');
    }

    private function purchaseCartons(float $cartons = 10): Purchase
    {
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => $cartons, 'unit' => 'carton', 'unit_price' => 1200,
            ]],
        ])->assertRedirect(route('purchases.index'));

        return Purchase::latest('id')->firstOrFail();
    }

    public function test_purchase_wholesale_retail_conversion_and_invoice_unchanged(): void
    {
        // POS screen par dono quantity information ke liye hain
        $this->actingAs($this->admin)->get(route('sales.create'))
            ->assertOk()->assertSee('Wholesale:')->assertSee('Retail:');

        // Purchase 10 carton = stock 120 pcs, cost per piece Rs.100
        $this->purchaseCartons(10);
        $this->assertSame(120.0, $this->stockQty());
        $this->assertSame(100.0, (float) $this->product->fresh()->cost_price);
        $this->assertSame('91 Pieces (7 Cotton + 7 Pieces)', $this->product->formatBaseQuantity(91));

        // Wholesale 2 carton = 24 pcs kam, baqi 96
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'wholesale', 'paid_amount' => 2800, 'discount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 1400]],
        ])->assertRedirect();
        $this->assertSame(96.0, $this->stockQty());
        $wholesaleSale = Sale::latest('id')->firstOrFail();
        $this->assertSame(2.0, (float) $wholesaleSale->items()->first()->quantity);

        // Invoice print same hai — extra wholesale/retail quantity nahi
        $this->actingAs($this->admin)->get(route('sales.invoicePrint', $wholesaleSale))
            ->assertOk()->assertSee('Carton Product')
            ->assertDontSee('Wholesale:')->assertDontSee('Retail:');

        // Retail 5 pcs = 5 kam, baqi 91 pcs (7 carton + 7 pcs)
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'retail', 'paid_amount' => 750, 'discount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 150]],
        ])->assertRedirect();
        $this->assertSame(91.0, $this->stockQty());

        // Decimal pieces nahi chalenge
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'retail', 'paid_amount' => 0, 'discount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 5.5, 'unit_price' => 150]],
        ])->assertSessionHasErrors('items');
        $this->assertSame(91.0, $this->stockQty());
    }

    public function test_returns_and_assignment_convert_cartons(): void
    {
        $purchase = $this->purchaseCartons(10);
        $this->assertSame(120.0, $this->stockQty());

        // Wholesale sale 2 carton, phir return 1 carton = stock +12 pcs
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'wholesale', 'paid_amount' => 2800, 'discount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 1400]],
        ])->assertRedirect();
        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame(96.0, $this->stockQty());

        $this->actingAs($this->admin)->post(route('sale-returns.store'), [
            'sale_id' => $sale->id,
            'items' => [['sale_item_id' => $sale->items()->first()->id, 'quantity' => 1]],
            'refund_method' => 'udhaar',
        ])->assertRedirect();
        $this->assertSame(108.0, $this->stockQty());

        // Purchase return 1 carton = stock -12 pcs
        $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'purchase_id' => $purchase->id,
            'return_date' => today()->toDateString(),
            'items' => [['purchase_item_id' => $purchase->items()->first()->id, 'quantity' => 1]],
            'refund_method' => 'due_adjustment',
        ])->assertRedirect();
        $this->assertSame(96.0, $this->stockQty());

        // Stock assignment 2 carton driver ko = vehicle par 24 pcs
        $vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Vehicle Stock',
            'type' => 'vehicle', 'is_active' => true,
        ]);
        $vehicle = Vehicle::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Vehicle 1',
            'plate_number' => 'XYZ-1', 'location_id' => $vehicleLocation->id, 'is_active' => true,
        ]);
        $this->actingAs($this->admin)->post(route('stock-assignments.store'), [
            'vehicle_id' => $vehicle->id,
            'assignment_date' => today()->toDateString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_type' => 'wholesale']],
        ])->assertRedirect(route('stock-assignments.index'));
        $this->assertSame(72.0, $this->stockQty());
        $this->assertSame(24.0, $this->stockQty($vehicleLocation));
    }

    public function test_kg_conversion_and_unit_size_required(): void
    {
        $sugar = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Sugar',
            'sku' => 'SG-1', 'unit' => 'kg', 'wholesale_unit' => 'bag',
            'unit_size' => 50, 'category' => 'General', 'is_active' => true,
        ]);
        // 10 bag = 500 kg, retail 5 kg ke baad 495 kg
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $sugar->id, 'product_name' => 'Sugar',
                'quantity' => 10, 'unit' => 'bag', 'unit_price' => 5000,
            ]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(500.0, (float) Stock::where('location_id', $this->main->id)
            ->where('product_id', $sugar->id)->value('quantity'));
        $this->assertSame(100.0, (float) $sugar->fresh()->cost_price);

        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'retail', 'paid_amount' => 0, 'discount' => 0,
            'items' => [['product_id' => $sugar->id, 'quantity' => 5, 'unit_price' => 120]],
        ])->assertRedirect();
        $this->assertSame(495.0, (float) Stock::where('location_id', $this->main->id)
            ->where('product_id', $sugar->id)->value('quantity'));

        // Conversion factor optional hai: khali ho to cheez Cotton mein hi rahegi
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'No Size Product', 'unit' => 'pcs', 'wholesale_unit' => 'cotton',
            'retail_price' => 100, 'wholesale_price' => 1000,
        ])->assertRedirect(route('products.index'));
        $noSize = Product::where('name', 'No Size Product')->first();
        $this->assertSame('cotton', $noSize->unit);
        $this->assertNull($noSize->unit_size);
    }
}
