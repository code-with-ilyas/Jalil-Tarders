<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Poora software units saaf: sirf Cotton/Liters/Pieces, purana kg/bag nazar nahi. */
class UnitsCleanWholeSoftwareTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $main;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->main = Location::create(['tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse', 'type' => 'warehouse', 'is_active' => true]);
    }

    private function legacyProduct(string $name, string $unit, string $wholesale, $factor, float $stock): Product
    {
        $p = Product::create(['tenant_id' => $this->tenant->id, 'name' => $name, 'unit' => $unit,
            'wholesale_unit' => $wholesale, 'unit_size' => $factor, 'is_active' => true]);
        $p->prices()->create(['type' => 'wholesale', 'price' => 1000]);
        $p->prices()->create(['type' => 'retail', 'price' => 100]);
        Stock::create(['tenant_id' => $this->tenant->id, 'location_id' => $this->main->id, 'product_id' => $p->id, 'quantity' => $stock]);

        return $p;
    }

    public function test_legacy_kg_bag_shows_cotton_everywhere_and_no_conversion(): void
    {
        $coke = $this->legacyProduct('Coke', 'kg', 'cotton_bag', 50, 10);
        $this->assertSame('Cotton', $coke->displayUnit());
        $this->assertSame('Cotton', $coke->displayWholesaleUnit());
        $this->assertFalse($coke->hasConversion());
        $this->assertSame('10 Cotton', $coke->formatBaseQuantity(10));
        $this->assertSame(2.0, $coke->toBaseQuantity(2, 'wholesale'));
        $this->assertTrue($coke->hasLegacyUnit());

        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()->assertSee('10 Cotton')->assertDontSee('10kg')->assertDontSee('Cotton Bag');
        $this->actingAs($this->admin)->get(route('stock-assignments.create'))
            ->assertOk()->assertSee('Cotton')->assertDontSee('cotton_bag')->assertDontSee('Wholesale (carton)');
    }

    public function test_biscuit_conversion_shows_cotton_and_pieces(): void
    {
        $biscuit = $this->legacyProduct('Biscuit', 'pcs', 'cotton', 18, 100);
        $this->assertTrue($biscuit->hasConversion());
        $this->assertSame('100 Pieces (5 Cotton + 10 Pieces)', $biscuit->formatBaseQuantity(100));
        $this->assertSame(36.0, $biscuit->toBaseQuantity(2, 'wholesale'));
        $this->assertFalse($biscuit->hasLegacyUnit());
    }

    public function test_old_data_list_command_deletes_nothing(): void
    {
        $this->legacyProduct('Coke', 'kg', 'cotton_bag', 50, 10);
        $this->artisan('units:old-data-list')->assertExitCode(0);
        $this->assertSame(1, Product::count());
    }
}
