<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Final 9 changes: Create wala logic poore system mein, Stock Assignment S.No header. */
class FinalNineUnitsCleanTest extends TestCase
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

    public function test_both_units_without_factor_retail_price_not_saved(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Cotton Item', 'wholesale_unit' => 'cotton', 'wholesale_price' => 1000,
            'unit' => 'pcs', 'retail_price' => 100, 'unit_size' => '',
        ])->assertRedirect(route('products.index'));

        $p = Product::where('name', 'Cotton Item')->firstOrFail();
        $this->assertSame('cotton', $p->unit);
        $this->assertTrue($p->hasWholesale());
        $this->assertFalse($p->hasRetail());
        $this->assertSame('Cotton', $p->unitLabel());
    }

    public function test_duplicate_cotton_dropdown_once_and_units_can_be_created(): void
    {
        Unit::create(['tenant_id' => $this->tenant->id, 'name' => 'Cotton', 'code' => 'cotton', 'applies_to' => 'wholesale', 'is_active' => true]);
        Unit::create(['tenant_id' => $this->tenant->id, 'name' => 'Cotton', 'code' => 'cotton', 'applies_to' => 'wholesale', 'is_active' => true]);
        $units = Unit::forProductDropdown();
        $this->assertSame(['cotton'], $units['wholesale']->pluck('code')->all());

        $this->actingAs($this->admin)->post(route('units.store'), [
            'name' => 'Bag', 'code' => 'bag', 'applies_to' => 'both',
        ])->assertRedirect(route('units.index'));
        $this->assertDatabaseHas('units', ['code' => 'bag']);
    }

    public function test_stock_assignment_sno_header_and_product_index_no_double(): void
    {
        $p = Product::create(['tenant_id' => $this->tenant->id, 'name' => 'Pepsi', 'unit' => 'cotton',
            'wholesale_unit' => 'cotton', 'unit_size' => null, 'is_active' => true]);
        $p->prices()->create(['type' => 'wholesale', 'price' => 1200]);

        $this->actingAs($this->admin)->get(route('stock-assignments.create'))
            ->assertOk()->assertSee('S.No')->assertSee('sa-sno', false);
        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()->assertSee('Unit: Cotton')->assertDontSee('R: Rs. 0');
        $this->actingAs($this->admin)->get(route('prices.index'))
            ->assertOk()->assertDontSee('Cotton / Cotton');
    }
}
