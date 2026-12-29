<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCostPriceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $location;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Customer',
            'type' => 'retail',
            'phone' => '03001234567',
            'is_active' => true,
        ]);
    }

    private function makeProduct(?float $costPrice = null, string $name = 'Cost Product'): Product
    {
        return Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => $name,
            'sku' => 'CP-' . uniqid(),
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'category' => 'General',
            'cost_price' => $costPrice,
            'is_active' => true,
        ]);
    }

    private function makeSale(Product $product, float $qty = 10, float $price = 100): Sale
    {
        $sale = Sale::create([
            'tenant_id' => $this->tenant->id,
            'invoice_no' => 'INV-' . uniqid(),
            'customer_id' => $this->customer->id,
            'location_id' => $this->location->id,
            'type' => 'retail',
            'total_amount' => $qty * $price,
            'paid_amount' => $qty * $price,
            'due_amount' => 0,
            'created_by' => $this->admin->id,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'unit' => 'pcs',
            'unit_price' => $price,
            'total' => $qty * $price,
        ]);

        return $sale;
    }

    private function makePurchaseItem(string $productName, float $qty, float $unitPrice): void
    {
        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Supplier ' . uniqid(),
            'is_active' => true,
        ]);
        $purchase = Purchase::create([
            'tenant_id' => $this->tenant->id,
            'purchase_no' => 'PUR-' . uniqid(),
            'supplier_id' => $supplier->id,
            'purchase_date' => today(),
            'items_summary' => $productName,
            'total_amount' => $qty * $unitPrice,
            'paid_amount' => 0,
            'due_amount' => $qty * $unitPrice,
            'status' => 'unpaid',
            'created_by' => $this->admin->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_name' => $productName,
            'quantity' => $qty,
            'unit' => 'pcs',
            'unit_price' => $unitPrice,
            'total' => $qty * $unitPrice,
        ]);
    }

    public function test_cost_price_saves_on_product_store_and_update(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Costed Product',
            'sku' => 'COST-1',
            'unit' => 'pcs',
            'wholesale_unit' => 'box', 'unit_size' => 12,
            'cost_price' => 75.5,
            'retail_price' => 120,
            'wholesale_price' => 110,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Costed Product')->firstOrFail();
        $this->assertEquals(75.5, (float) $product->cost_price);

        $this->actingAs($this->admin)->put(route('products.update', $product), [
            'name' => 'Costed Product',
            'sku' => 'COST-1',
            'unit' => 'pcs',
            'wholesale_unit' => 'box', 'unit_size' => 12,
            'cost_price' => 80,
            'retail_price' => 120,
            'wholesale_price' => 110,
            'is_active' => 1,
        ])->assertRedirect(route('products.index'));

        $this->assertEquals(80, (float) $product->fresh()->cost_price);
    }

    public function test_cost_price_displays_on_index_and_show(): void
    {
        $product = $this->makeProduct(60);
        $product->prices()->create(['type' => 'retail', 'price' => 100]);
        $product->prices()->create(['type' => 'wholesale', 'price' => 90]);

        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()
            ->assertSee('Cost Price')
            ->assertSee('60.00');

        $this->actingAs($this->admin)->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Cost Price (Khareed)')
            ->assertSee('Retail margin 40.0%');
    }

    public function test_purchase_updates_matched_product_cost_price(): void
    {
        $product = $this->makeProduct(null, 'Widget A');
        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Widget Supplier',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [
                ['product_name' => 'widget a', 'quantity' => 5, 'unit' => 'pcs', 'unit_price' => 42],
            ],
        ])->assertRedirect(route('purchases.index'));

        $this->assertEquals(42, (float) $product->fresh()->cost_price);
    }

    public function test_profit_report_uses_cost_price_when_set(): void
    {
        $product = $this->makeProduct(60);
        // Purchase average 90 hai, lekin Cost Price 60 ko tarjeeh milegi
        $this->makePurchaseItem('Cost Product', 10, 90);
        $this->makeSale($product, 10, 100);

        $response = $this->actingAs($this->admin)->get(route('reports.profit.index'));

        $response->assertOk();
        $response->assertViewHas('cogs', 600.0);
        $response->assertViewHas('grossProfit', 400.0);
    }

    public function test_profit_report_falls_back_to_purchase_average_without_cost_price(): void
    {
        $product = $this->makeProduct(null);
        $this->makePurchaseItem('Cost Product', 10, 50);
        $this->makeSale($product, 10, 100);

        $response = $this->actingAs($this->admin)->get(route('reports.profit.index'));

        $response->assertOk();
        $response->assertViewHas('cogs', 500.0);
        $response->assertViewHas('grossProfit', 500.0);
    }

    public function test_profit_report_cogs_reduces_with_sale_returns(): void
    {
        $product = $this->makeProduct(60);
        $sale = $this->makeSale($product, 10, 100);
        $saleItem = $sale->items->first();

        $this->actingAs($this->admin)->post(route('sale-returns.store'), [
            'sale_id' => $sale->id,
            'items' => [
                ['sale_item_id' => $saleItem->id, 'quantity' => 4],
            ],
            'refund_method' => 'udhaar',
        ])->assertRedirect(route('sale-returns.index'));

        // Net sold 6 x cost 60 = 360 COGS; revenue 1000 − 400 = 600
        $response = $this->actingAs($this->admin)->get(route('reports.profit.index'));
        $response->assertViewHas('cogs', 360.0);
        $response->assertViewHas('revenue', 600.0);
    }
}
