<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MainWarehouseOnlyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Warehouse $warehouse;
    private Location $mainLocation;
    private Location $otherLocation;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse', 'is_active' => true,
        ]);
        $this->mainLocation = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse',
            'type' => 'warehouse', 'warehouse_id' => $this->warehouse->id, 'is_active' => true,
        ]);
        // Purani doosri location — history rahegi, lekin select/add nahi hogi
        $this->otherLocation = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Old Shop',
            'type' => 'shop', 'is_active' => true,
        ]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Product',
            'sku' => 'MP-1', 'unit' => 'pcs', 'wholesale_unit' => 'box',
            'category' => 'General', 'is_active' => true,
        ]);
        Stock::create([
            'tenant_id' => $this->tenant->id, 'location_id' => $this->mainLocation->id,
            'product_id' => $this->product->id, 'quantity' => 50,
        ]);
        Stock::create([
            'tenant_id' => $this->tenant->id, 'location_id' => $this->otherLocation->id,
            'product_id' => $this->product->id, 'quantity' => 50,
        ]);
    }

    public function test_no_second_warehouse_or_location_can_be_added(): void
    {
        // Add buttons nazar nahi aate
        $this->actingAs($this->admin)->get(route('warehouses.index'))
            ->assertOk()->assertSee('Main Warehouse')->assertDontSee('Add Warehouse');
        $this->actingAs($this->admin)->get(route('locations.index'))
            ->assertOk()->assertSee('Add Main Warehouse');

        // Direct URL / POST se bhi add band hai
        $this->actingAs($this->admin)->get(route('warehouses.create'))
            ->assertRedirect(route('warehouses.index'))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('warehouses.store'), ['name' => 'Second Warehouse'])
            ->assertRedirect(route('warehouses.index'))->assertSessionHas('error');
        $this->assertSame(1, Warehouse::count());

        // Location create page khulta hai, add bhi hota hai — sirf Main Warehouse
        $this->actingAs($this->admin)->get(route('locations.create'))
            ->assertOk()->assertSee('Add Main Warehouse');
        $countBefore = Location::count();
        $this->actingAs($this->admin)->post(route('locations.store'), [
            'name' => 'Main Warehouse', 'type' => 'shop',
        ])->assertRedirect(route('locations.index'))->assertSessionHas('success');
        $this->assertSame($countBefore, Location::count());
        $this->assertSame('warehouse', $this->mainLocation->fresh()->type);
    }

    public function test_stock_assignment_uses_main_warehouse_only_without_select(): void
    {
        $vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Vehicle 1 Stock',
            'type' => 'vehicle', 'is_active' => true,
        ]);
        $vehicle = Vehicle::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Vehicle 1',
            'plate_number' => 'ABC-123', 'location_id' => $vehicleLocation->id,
            'is_active' => true,
        ]);

        $html = $this->actingAs($this->admin)->get(route('stock-assignments.create'))
            ->assertOk()->assertSee('Main Warehouse')
            ->assertDontSee('Select Source')
            ->getContent();
        $this->assertStringNotContainsString('<select name="from_location_id"', $html);
        $this->assertStringContainsString('type="hidden" name="from_location_id"', $html);

        // Doosri location bhejne par bhi stock Main Warehouse se jata hai
        $this->actingAs($this->admin)->post(route('stock-assignments.store'), [
            'from_location_id' => $this->otherLocation->id,
            'vehicle_id' => $vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [['product_id' => $this->product->id, 'quantity' => 5]],
        ])->assertRedirect(route('stock-assignments.index'));

        $assignment = StockAssignment::latest('id')->firstOrFail();
        $this->assertSame($this->mainLocation->id, (int) $assignment->from_location_id);
        $this->assertSame(45.0, (float) Stock::where('location_id', $this->mainLocation->id)
            ->where('product_id', $this->product->id)->value('quantity'));
        $this->assertSame(50.0, (float) Stock::where('location_id', $this->otherLocation->id)
            ->where('product_id', $this->product->id)->value('quantity'));
    }

    public function test_pos_customer_between_barcode_and_products_and_sale_from_main_warehouse(): void
    {
        $html = $this->actingAs($this->admin)->get(route('sales.create'))
            ->assertOk()->assertSee('Main Warehouse')
            ->getContent();

        // Customer top par Barcode aur Products ke darmiyan hai
        $barcodePos = strpos($html, 'id="barcode_input"');
        $customerPos = strpos($html, 'id="customer_id"');
        $productPos = strpos($html, 'id="product_select"');
        $this->assertNotFalse($barcodePos);
        $this->assertNotFalse($customerPos);
        $this->assertNotFalse($productPos);
        $this->assertLessThan($customerPos, $barcodePos);
        $this->assertLessThan($productPos, $customerPos);

        // Location select nahi hai — Main Warehouse fix hai
        $this->assertStringNotContainsString('<select name="location_id"', $html);
        $this->assertStringContainsString('type="hidden" name="location_id"', $html);

        // Doosri location bhejne par bhi sale Main Warehouse se hoti hai
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'location_id' => $this->otherLocation->id,
            'type' => 'retail', 'paid_amount' => 200, 'discount' => 0,
            'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100]],
        ])->assertRedirect();

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertSame($this->mainLocation->id, (int) $sale->location_id);
        $this->assertSame(48.0, (float) Stock::where('location_id', $this->mainLocation->id)
            ->where('product_id', $this->product->id)->value('quantity'));
    }
}
