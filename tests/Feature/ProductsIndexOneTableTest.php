<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductsIndexOneTableTest extends TestCase
{
    public function test_products_page_is_one_table_card_with_live_search_and_retail_cotton(): void
    {
        $view = file_get_contents(resource_path('views/products/index.blade.php'));

        // Heading/buttons alag header slot mein nahi — sab aik hi table card mein.
        $this->assertStringNotContainsString('<x-slot name="header">', $view);
        $this->assertStringContainsString('Sara page aik hi table card mein', $view);
        foreach (['Products', 'Manage your inventory products and pricing', 'Dashboard', 'Add Product'] as $text) {
            $this->assertStringContainsString($text, $view);
        }

        // Live search card ke andar aik hi dafa (layout JS isi ko wire karega, duplicate nahi banega).
        $this->assertSame(1, substr_count($view, 'placeholder="Live search..."'));
        $this->assertStringContainsString('data-live-search', $view);

        // Retail aur Wholesale dono price ke saath Cotton text.
        $this->assertStringContainsString("retailPrice(), 2) }} <span", $view);
        $this->assertStringContainsString("wholesalePrice(), 2) }} <span", $view);
        $this->assertGreaterThanOrEqual(2, substr_count($view, '>Cotton</span>'));

        // Compact table, S.No pagination aur columns waisay hi.
        $this->assertStringContainsString('px-3 py-1.5', $view);
        $this->assertStringContainsString('$products->firstItem() + $loop->index', $view);
        foreach (['S.No', 'Product Name', 'SKU / Category', 'Current Stock', 'Cost Price', 'Retail Price', 'Wholesale Price', 'Status', 'Actions'] as $column) {
            $this->assertStringContainsString($column, $view);
        }
    }
}
