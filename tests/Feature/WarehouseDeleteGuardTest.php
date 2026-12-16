<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseDeleteGuardTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
    }

    private function makeWarehouseWithLocation(): Warehouse
    {
        $warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Guard Warehouse',
            'is_active' => true,
        ]);

        Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => $warehouse->name,
            'type' => 'warehouse',
            'warehouse_id' => $warehouse->id,
            'is_active' => true,
        ]);

        return $warehouse->fresh();
    }

    public function test_warehouse_with_stock_cannot_be_deleted(): void
    {
        $warehouse = $this->makeWarehouseWithLocation();

        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Stocked Product',
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'is_active' => true,
        ]);

        Stock::create([
            'tenant_id' => $this->tenant->id,
            'location_id' => $warehouse->location->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('warehouses.destroy', $warehouse))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id]);
    }

    public function test_warehouse_with_open_assignment_cannot_be_deleted(): void
    {
        $warehouse = $this->makeWarehouseWithLocation();

        $vehicleLocation = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Vehicle Location',
            'type' => 'vehicle',
            'is_active' => true,
        ]);

        StockAssignment::create([
            'tenant_id' => $this->tenant->id,
            'assignment_no' => 'SA-TEST-1',
            'from_location_id' => $warehouse->location->id,
            'to_location_id' => $vehicleLocation->id,
            'assignment_date' => now()->toDateString(),
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('warehouses.destroy', $warehouse))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id]);
    }

    public function test_empty_warehouse_can_be_deleted(): void
    {
        $warehouse = $this->makeWarehouseWithLocation();

        $this->actingAs($this->admin)
            ->delete(route('warehouses.destroy', $warehouse))
            ->assertRedirect(route('warehouses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('warehouses', ['id' => $warehouse->id]);
    }
}
