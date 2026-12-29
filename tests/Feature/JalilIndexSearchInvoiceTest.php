<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JalilIndexSearchInvoiceTest extends TestCase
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

    public function test_paid_purchase_has_no_edit_button_and_edit_is_blocked(): void
    {
        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Paid Supplier',
            'phone' => '03001234567', 'is_active' => true,
        ]);
        $paid = Purchase::create([
            'tenant_id' => $this->tenant->id, 'purchase_no' => 'PUR-PAID-1',
            'supplier_id' => $supplier->id, 'purchase_date' => today(),
            'items_summary' => 'Paid items', 'total_amount' => 1000,
            'paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid',
            'created_by' => $this->admin->id,
        ]);
        $partial = Purchase::create([
            'tenant_id' => $this->tenant->id, 'purchase_no' => 'PUR-PART-1',
            'supplier_id' => $supplier->id, 'purchase_date' => today(),
            'items_summary' => 'Partial items', 'total_amount' => 1000,
            'paid_amount' => 400, 'due_amount' => 600, 'status' => 'partial',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('purchases.index'))
            ->assertOk()
            ->assertDontSee(route('purchases.edit', $paid), false)
            ->assertSee(route('purchases.edit', $partial), false);

        $this->actingAs($this->admin)->get(route('purchases.show', $paid))
            ->assertOk()->assertDontSee(route('purchases.edit', $paid), false);

        $this->actingAs($this->admin)->get(route('purchases.edit', $paid))
            ->assertRedirect()->assertSessionHas('error');
    }

    public function test_products_index_100_per_page_server_search_and_no_product_prices_link(): void
    {
        for ($i = 1; $i <= 105; $i++) {
            Product::create([
                'tenant_id' => $this->tenant->id,
                'name' => 'Prod-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'sku' => 'SKU-' . $i, 'unit' => 'pcs', 'wholesale_unit' => 'box',
                'category' => 'General', 'is_active' => true,
            ]);
        }

        // 100 per page: latest 100 (105..006) first page par, 005 nahi
        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()->assertSee('Prod-105')->assertSee('Prod-006')
            ->assertDontSee('Prod-005')
            ->assertDontSee('Product Prices')
            ->assertSee('S.No')->assertSee('data-live-search', false);

        // Server-side search: purani entry first page se milti hai
        $this->actingAs($this->admin)->get(route('products.index', ['search' => 'Prod-001']))
            ->assertOk()->assertSee('Prod-001')->assertDontSee('Prod-105');
    }

    public function test_invoice_numbers_start_inv_01_and_sale_return_searches_them(): void
    {
        $location = Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Shop',
            'type' => 'shop', 'is_active' => true,
        ]);
        $product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Return Product',
            'sku' => 'RP-1', 'unit' => 'pcs', 'wholesale_unit' => 'box',
            'category' => 'General', 'is_active' => true,
        ]);

        $result = app(SaleService::class)->createSale([
            'location_id' => $location->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 100]],
            'paid_amount' => 200,
        ], $this->admin);

        $this->assertSame('INV-01', $result['sale']->invoice_no);

        // Sale return mein INV-01, INV-1 aur sirf 1 — teeno se items milte hain
        foreach (['INV-01', 'INV-1', '1'] as $term) {
            $this->actingAs($this->admin)
                ->get(route('sale-returns.create', ['invoice_no' => $term]))
                ->assertOk()->assertSee('INV-01')->assertSee('Return Product');
        }
    }
}
