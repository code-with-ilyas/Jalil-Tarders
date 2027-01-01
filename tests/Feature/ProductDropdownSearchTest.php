<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductDropdownSearchTest extends TestCase
{
    public function test_shop_order_product_dropdown_has_search_inside(): void
    {
        $view = file_get_contents(resource_path('views/shop-orders/partials/form.blade.php'));

        // Select-only button, search dropdown ke andar, hidden product_id submit hota hai.
        $this->assertStringContainsString('item-product-search', $view);
        $this->assertStringContainsString('item-product-btn', $view);
        $this->assertStringContainsString('type="hidden" name="items[', $view);
        $this->assertStringNotContainsString('<select name="items[', $view);
        // Product chunte hi price khud ata hai, total logic waisa hi.
        $this->assertStringContainsString('priceInput.value=p.price', $view);
    }

    public function test_stocks_product_filter_dropdown_has_search_inside(): void
    {
        $view = file_get_contents(resource_path('views/stocks/index.blade.php'));

        $this->assertStringContainsString('productSearch', $view);
        $this->assertStringContainsString('filteredProducts()', $view);
        $this->assertStringContainsString('All Products', $view);
        $this->assertStringNotContainsString('<select x-model="productId"', $view);
        // Filter logic waisa hi: product_id param jata hai.
        $this->assertStringContainsString("params.set('product_id', this.productId)", $view);
    }
}
