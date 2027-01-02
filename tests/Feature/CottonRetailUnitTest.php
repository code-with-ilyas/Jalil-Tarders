<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Units page par direct Cotton Retail Only entry, Wholesale Cotton ke saath. */
class CottonRetailUnitTest extends TestCase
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

    public function test_cotton_retail_only_entry_shows_once_and_in_retail_dropdown(): void
    {
        $this->actingAs($this->admin);

        // Page dobara khulne par bhi duplicate entry nahi banegi.
        Unit::ensureDefaultsExist();
        Unit::ensureDefaultsExist();

        $this->assertSame(1, Unit::where('code', 'cotton')->where('applies_to', 'retail')->count());
        $this->assertSame(1, Unit::where('code', 'cotton')->where('applies_to', 'wholesale')->count());
        $this->assertDatabaseHas('units', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Cotton',
            'code' => 'cotton',
            'applies_to' => 'retail',
            'is_active' => true,
        ]);

        $this->get(route('units.index'))
            ->assertOk()
            ->assertSee('Cotton')
            ->assertSee('Retail Only')
            ->assertSee('Wholesale Only')
            ->assertSee('Liters')
            ->assertSee('Pieces');

        $units = Unit::forProductDropdown();
        $this->assertSame(['cotton', 'liter', 'pcs'], $units['retail']->pluck('code')->all());
        $this->assertSame(['cotton'], $units['wholesale']->pluck('code')->all());
    }

    public function test_product_with_retail_and_wholesale_cotton_saves_both_prices(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Cotton Retail Item',
            'wholesale_unit' => 'cotton',
            'wholesale_price' => 1000,
            'unit' => 'cotton',
            'retail_price' => 1100,
            'unit_size' => '',
        ])->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Cotton Retail Item')->firstOrFail();
        $this->assertSame('cotton', $product->unit);
        $this->assertSame('cotton', $product->wholesale_unit);
        $this->assertTrue($product->hasWholesale());
        $this->assertTrue($product->hasRetail());
        $this->assertSame('Cotton', $product->unitLabel());
    }
}
