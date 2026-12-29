<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * POS Picture 2 quantity popup: product select hote hi
 * "Quantity kitni hai?" popup khulta hai, 1 se 10 table se
 * select ya quantity likh kar Enter, phir item cart mein add.
 */
class PosQuantityPopupTest extends TestCase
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
        Location::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Main Warehouse',
            'type' => 'warehouse', 'is_active' => true,
        ]);
        $product = Product::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Cooking Oil 1L',
            'sku' => 'CO-1', 'unit' => 'pcs', 'wholesale_unit' => 'carton',
            'unit_size' => 12, 'category' => 'General', 'is_active' => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => 150]);
        $product->prices()->create(['type' => 'wholesale', 'price' => 1400]);
    }

    public function test_pos_product_select_opens_quantity_popup_picture2(): void
    {
        $this->actingAs($this->admin)->get(route('sales.create'))
            ->assertOk()
            // Picture 2 popup markup
            ->assertSee('Quantity kitni hai?')
            ->assertSee('id="qty-popup"', false)
            ->assertSee('id="qty-input"', false)
            ->assertSee('Ya quantity khud likhen:')
            ->assertSee('Add to Cart')
            ->assertSee('Number click karen ya likh kar Enter dabayen')
            // 1 se 10 table
            ->assertSee('data-qty="1"', false)
            ->assertSee('data-qty="5"', false)
            ->assertSee('data-qty="10"', false)
            ->assertSee('confirmQtyPopup(5)', false)
            // Quantity likh kar Enter
            ->assertSee("event.key==='Enter'", false)
            ->assertSee('confirmQtyPopup();', false)
            // Product select par popup khulta hai, direct qty 1 add nahi
            ->assertSee('openQtyPopup(productId);', false)
            ->assertSee('function openQtyPopup(productId)', false)
            ->assertSee('function confirmQtyPopup(qty)', false)
            ->assertSee('addProductToCart(product.id, value)', false)
            // Esc / Cancel se popup band, item add nahi
            ->assertSee('function closeQtyPopup()', false)
            // Cart quantity normal size, value saaf — popup style cart par nahi
            ->assertSee('class="qty-popup-input"', false)
            ->assertDontSee('id="qty-input" class="qty-input"', false)
            ->assertSee('width: 56px;', false)
            ->assertSee('.qty-popup-input { flex: 1;', false)
            // Customer select/Enter ke baad cursor next field Products par jump
            ->assertSee('id="customer_id" class="w-full searchable-select pos-nav-field" data-next="product_select"', false)
            ->assertDontSee('id="customer_id" class="w-full searchable-select pos-nav-field" data-next="sale_type"', false)
            ->assertSee("$('#customer_id').on('select2:select', function() {", false)
            ->assertSee('setTimeout(focusProductsField, 50);', false)
            ->assertSee('function focusProductsField()', false)
            ->assertSee("focusField('product_select');", false)
            // Select2 selection box par Enter bhi next field par jump kare
            ->assertSee("$(document).on('keydown', '.select2-container', function(e) {", false)
            ->assertSee("const field = $(this).prev('select.pos-nav-field');", false);
    }
}
