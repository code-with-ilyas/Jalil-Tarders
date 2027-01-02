<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Units sirf Cotton/Liters/Pieces, conversion factor optional, money fields khali. */
class UnitsConversionMoneyEmptyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Supplier $supplier;
    private Location $main;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'name' => 'S', 'is_active' => true]);
        $this->main = Location::create(['tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse', 'type' => 'warehouse', 'is_active' => true]);
    }

    public function test_default_and_created_units_in_dropdowns(): void
    {
        Unit::create(['tenant_id' => $this->tenant->id, 'name' => 'Bag', 'code' => 'bag', 'applies_to' => 'wholesale', 'is_active' => true]);
        $units = Unit::forProductDropdown();
        $this->assertSame(['liter', 'pcs'], $units['retail']->pluck('code')->sort()->values()->all());
        $this->assertSame(['bag', 'cotton'], $units['wholesale']->pluck('code')->sort()->values()->all());
    }

    public function test_factor_empty_cotton_stays_cotton_purchase_sale(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Plain Cotton Item', 'unit' => 'pcs', 'wholesale_unit' => 'cotton',
            'unit_size' => '', 'retail_price' => 500, 'wholesale_price' => 450,
        ])->assertRedirect(route('products.index'));
        $product = Product::where('name', 'Plain Cotton Item')->first();
        $this->assertSame('cotton', $product->unit);
        $this->assertNull($product->unit_size);

        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 100, 'unit' => 'cotton', 'unit_price' => 400]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(100.0, (float) Stock::where('product_id', $product->id)->value('quantity'));

        // Sale mein paid/discount khali bhejna bhi chalega (money fields default khali)
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'type' => 'wholesale', 'paid_amount' => '', 'discount' => '',
            'items' => [['product_id' => $product->id, 'quantity' => 20, 'unit_price' => 450]],
        ])->assertRedirect();
        $this->assertSame(80.0, (float) Stock::where('product_id', $product->id)->value('quantity'));
    }

    public function test_biscuit_and_oil_factor_converts(): void
    {
        foreach ([['Biscuit', 'pcs', 18], ['Muballal Oil', 'liter', 16]] as [$name, $unit, $factor]) {
            $this->actingAs($this->admin)->post(route('products.store'), [
                'name' => $name, 'unit' => $unit, 'wholesale_unit' => 'cotton',
                'unit_size' => $factor, 'retail_price' => 50, 'wholesale_price' => 800,
            ])->assertRedirect(route('products.index'));
            $product = Product::where('name', $name)->first();
            $this->assertSame($unit, $product->unit);
            $this->assertSame((float) $factor, (float) $product->unit_size);
            $this->assertTrue($product->hasConversion());
        }
    }

    public function test_pos_money_fields_empty_by_default(): void
    {
        $html = $this->actingAs($this->admin)->get(route('sales.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="discount" id="discount" value="0"', $html);
        $this->assertStringNotContainsString('name="paid_amount" id="paid_amount" value="0"', $html);
        $this->assertStringNotContainsString('placeholder="0.00"', $html);
    }

    public function test_wholesale_only_and_retail_only_products(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Wholesale Only', 'wholesale_unit' => 'cotton', 'unit' => '', 'wholesale_price' => 900, 'retail_price' => '',
        ])->assertRedirect(route('products.index'));
        $w = Product::where('name', 'Wholesale Only')->first();
        $this->assertSame('cotton', $w->unit);
        $this->assertSame(900.0, (float) $w->wholesalePrice());
        $this->assertSame(0.0, (float) $w->retailPrice());

        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Retail Only', 'wholesale_unit' => '', 'unit' => 'pcs', 'wholesale_price' => '', 'retail_price' => 50,
        ])->assertRedirect(route('products.index'));
        $r = Product::where('name', 'Retail Only')->first();
        $this->assertSame('pcs', $r->unit);
        $this->assertSame(50.0, (float) $r->retailPrice());
        $this->assertSame(0.0, (float) $r->wholesalePrice());
    }

    public function test_product_create_clean_one_card_sequence(): void
    {
        $html = $this->actingAs($this->admin)->get(route('products.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString('No Wholesale', $html);
        $this->assertStringNotContainsString('No Retail', $html);
        $this->assertStringNotContainsString('Example —', $html);
        $positions = array_map(fn ($t) => strpos($html, $t), ['Cost Price', 'Wholesale Unit', 'Wholesale Price', 'Retail Unit', 'Retail Price']);
        $sorted = $positions; sort($sorted);
        $this->assertSame($sorted, $positions);
    }
}
