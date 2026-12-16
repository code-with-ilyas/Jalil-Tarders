<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAssignmentEditTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $warehouseLocation;
    private Location $vehicleLocation;
    private Vehicle $vehicle;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->warehouseLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
        $this->vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vehicle 1 Stock',
            'type' => 'vehicle',
            'is_active' => true,
        ]);
        $this->vehicle = Vehicle::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vehicle 1',
            'plate_number' => 'ABC-123',
            'location_id' => $this->vehicleLocation->id,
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

        Stock::create([
            'tenant_id' => $this->tenant->id,
            'location_id' => $this->warehouseLocation->id,
            'product_id' => $this->product->id,
            'quantity' => 100,
        ]);
    }

    private function createAssignment(float $qty = 10): StockAssignment
    {
        $this->actingAs($this->admin)->post(route('stock-assignments.store'), [
            'from_location_id' => $this->warehouseLocation->id,
            'vehicle_id' => $this->vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => $qty],
            ],
        ])->assertRedirect(route('stock-assignments.index'));

        return StockAssignment::latest('id')->firstOrFail();
    }

    private function stockAt(Location $location): float
    {
        return (float) (Stock::where('location_id', $location->id)
            ->where('product_id', $this->product->id)
            ->value('quantity') ?? 0);
    }

    public function test_edit_page_renders(): void
    {
        $assignment = $this->createAssignment();

        $this->actingAs($this->admin)
            ->get(route('stock-assignments.edit', $assignment))
            ->assertOk()
            ->assertSee('Edit Stock Assignment');
    }

    public function test_edit_increase_moves_more_stock_to_vehicle(): void
    {
        $assignment = $this->createAssignment(10);
        $item = $assignment->items->first();

        $this->actingAs($this->admin)->put(route('stock-assignments.update', $assignment), [
            'vehicle_id' => $this->vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [$item->id => ['quantity' => 15]],
        ])->assertRedirect(route('stock-assignments.show', $assignment));

        $this->assertEquals(85, $this->stockAt($this->warehouseLocation));
        $this->assertEquals(15, $this->stockAt($this->vehicleLocation));
        $this->assertEquals(15, (float) $item->fresh()->quantity);
    }

    public function test_edit_decrease_returns_stock_to_warehouse(): void
    {
        $assignment = $this->createAssignment(10);
        $item = $assignment->items->first();

        $this->actingAs($this->admin)->put(route('stock-assignments.update', $assignment), [
            'vehicle_id' => $this->vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [$item->id => ['quantity' => 6]],
        ])->assertRedirect(route('stock-assignments.show', $assignment));

        $this->assertEquals(94, $this->stockAt($this->warehouseLocation));
        $this->assertEquals(6, $this->stockAt($this->vehicleLocation));
        $this->assertEquals(6, (float) $item->fresh()->quantity);
    }

    public function test_edit_below_sold_quantity_is_blocked(): void
    {
        $assignment = $this->createAssignment(10);
        $item = $assignment->items->first();

        // Gaari se 6 bik gaye — sirf 4 bacha
        Stock::where('location_id', $this->vehicleLocation->id)
            ->where('product_id', $this->product->id)
            ->update(['quantity' => 4]);

        $this->actingAs($this->admin)->put(route('stock-assignments.update', $assignment), [
            'vehicle_id' => $this->vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [$item->id => ['quantity' => 5]],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(90, $this->stockAt($this->warehouseLocation));
        $this->assertEquals(4, $this->stockAt($this->vehicleLocation));
        $this->assertEquals(10, (float) $item->fresh()->quantity);
    }

    public function test_edit_increase_beyond_warehouse_stock_is_blocked(): void
    {
        $assignment = $this->createAssignment(10);
        $item = $assignment->items->first();

        $this->actingAs($this->admin)->put(route('stock-assignments.update', $assignment), [
            'vehicle_id' => $this->vehicle->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [$item->id => ['quantity' => 500]],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(90, $this->stockAt($this->warehouseLocation));
        $this->assertEquals(10, $this->stockAt($this->vehicleLocation));
    }

    public function test_fully_returned_assignment_cannot_be_edited(): void
    {
        $assignment = $this->createAssignment(10);

        $this->actingAs($this->admin)
            ->post(route('stock-assignments.full-return', $assignment));

        $this->assertEquals('returned', $assignment->fresh()->status);

        $this->actingAs($this->admin)
            ->get(route('stock-assignments.edit', $assignment))
            ->assertRedirect(route('stock-assignments.index'))
            ->assertSessionHas('error');
    }

    public function test_vehicle_change_moves_stock_to_new_vehicle(): void
    {
        $assignment = $this->createAssignment(10);
        $item = $assignment->items->first();

        $vehicle2Location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vehicle 2 Stock',
            'type' => 'vehicle',
            'is_active' => true,
        ]);
        $vehicle2 = Vehicle::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vehicle 2',
            'plate_number' => 'XYZ-789',
            'location_id' => $vehicle2Location->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->put(route('stock-assignments.update', $assignment), [
            'vehicle_id' => $vehicle2->id,
            'assignment_date' => now()->format('Y-m-d'),
            'items' => [$item->id => ['quantity' => 10]],
        ])->assertRedirect(route('stock-assignments.show', $assignment));

        $this->assertEquals(0, $this->stockAt($this->vehicleLocation));
        $this->assertEquals(10, $this->stockAt($vehicle2Location));
        $this->assertEquals($vehicle2->id, $assignment->fresh()->vehicle_id);
        $this->assertEquals($vehicle2Location->id, $assignment->fresh()->to_location_id);
    }
}
