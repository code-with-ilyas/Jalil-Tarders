<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Combined: Product Add/Edit easy portions (Wholesale alag, Retail alag,
 * auto hisaab) + Purchase page fix (product select par wholesale unit aur
 * Unit Size sahi load, unit select free-text nahi, live hisaab,
 * server par galat unit / decimal pieces block).
 * Asal page wala tareeqa test hota hai — pehle test unit khud bhejta tha,
 * page se product select karne wala rasta test nahi hua tha.
 */
class ProductPurchaseEasyTest extends TestCase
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
            'tenant_id' => $this->tenant->id, 'name' => 'Easy Supplier', 'is_active' => true,
        ]);
        $this->main = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse',
            'type' => 'warehouse', 'is_active' => true,
        ]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Easy Carton Product',
            'sku' => 'EC-1', 'unit' => 'pcs', 'wholesale_unit' => 'carton',
            'unit_size' => 12, 'category' => 'General', 'is_active' => true,
            'cost_price' => 100,
        ]);
        $this->product->prices()->create(['type' => 'retail', 'price' => 150]);
        $this->product->prices()->create(['type' => 'wholesale', 'price' => 1440]);
    }

    private function stockQty(): float
    {
        return (float) Stock::where('location_id', $this->main->id)
            ->where('product_id', $this->product->id)->value('quantity');
    }

    public function test_product_add_edit_easy_portions(): void
    {
        foreach ([route('products.create'), route('products.edit', $this->product)] as $url) {
            $this->actingAs($this->admin)->get($url)
                ->assertOk()
                ->assertSee('Product Information')
                ->assertSee('Wholesale')
                ->assertSee('Retail')
                ->assertSee('Conversion Factor (optional)')
                ->assertSee('Wholesale Price / Box')
                ->assertSee('Retail Price / Piece')
                ->assertSee('Cost Price / Piece')
                ->assertSee('Khali = no conversion')
                ->assertSee('name="wholesale_unit"', false)
                ->assertSee('name="unit_size"', false)
                ->assertSee('name="wholesale_price"', false)
                ->assertSee('name="retail_price"', false);
        }

        // Side by side cards (picture jaisa) + units dropdown se select,
        // by default kuch select nahi — create page par dono khaali.
        $this->actingAs($this->admin)->get(route('products.create'))
            ->assertOk()
            ->assertSee('lg:grid-cols-2', false)
            ->assertSee('Select wholesale unit')
            ->assertSee('Select retail unit')
            ->assertSee('selectedCode: ""', false);
    }

    public function test_purchase_page_loads_wholesale_unit_and_size_and_converts(): void
    {
        // Asal page: product select karne par wholesale unit + Unit Size
        // products data mein maujood hon, unit select ho, live hisaab ho
        $this->actingAs($this->admin)->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Easy Carton Product')
            ->assertSee('carton')
            ->assertSee('Wholesale (')
            ->assertSee('Retail (')
            ->assertSee('stock Main Warehouse mein plus hoga')
            ->assertSee('10 carton x 12 = 120 pcs');

        // Purchase 10 carton = stock 120 pcs, cost Rs.100 per piece
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => 10, 'unit' => 'carton', 'unit_price' => 1200,
            ]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(120.0, $this->stockQty());
        $this->assertSame(100.0, (float) $this->product->fresh()->cost_price);

        // Edit page par bhi wholesale unit + Unit Size load hon
        $purchase = Purchase::latest('id')->firstOrFail();
        $this->actingAs($this->admin)->get(route('purchases.edit', $purchase))
            ->assertOk()
            ->assertSee('carton')
            ->assertSee('Wholesale (')
            ->assertSee('stock Main Warehouse mein plus hoga');
    }

    public function test_wrong_unit_and_decimal_pieces_blocked(): void
    {
        // Galat unit server par rukegi, galat stock nahi banega
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => 10, 'unit' => 'dozen', 'unit_price' => 1200,
            ]],
        ])->assertSessionHasErrors('items');
        $this->assertSame(0.0, $this->stockQty());
        $this->assertSame(0, Purchase::count());

        // Decimal pieces nahi chalenge
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => 5.5, 'unit' => 'pcs', 'unit_price' => 100,
            ]],
        ])->assertSessionHasErrors('items');
        $this->assertSame(0.0, $this->stockQty());

        // Retail pcs sahi quantity chalegi
        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id, 'product_name' => $this->product->name,
                'quantity' => 5, 'unit' => 'pcs', 'unit_price' => 100,
            ]],
        ])->assertRedirect(route('purchases.index'));
        $this->assertSame(5.0, $this->stockQty());
    }
}
