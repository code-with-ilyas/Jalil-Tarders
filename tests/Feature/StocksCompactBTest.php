<?php

namespace Tests\Feature;

use Tests\TestCase;

class StocksCompactBTest extends TestCase
{
    public function test_stocks_page_is_compact_b_without_sidebar_and_all_controls_preserved(): void
    {
        $index = file_get_contents(resource_path('views/stocks/index.blade.php'));
        $list = file_get_contents(resource_path('views/stocks/partials/grouped-list.blade.php'));
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        // Sidebar nahi is page par (Products ke saath), wapas Dashboard link hai.
        $this->assertStringContainsString("routeIs('products.index', 'stocks.index')", $layout);
        $this->assertStringContainsString("route('dashboard')", $index);
        $this->assertStringContainsString("route('stocks.create')", $index);

        // Compact B strip: summary + search ek line, filters ek line.
        foreach (['Total Units', 'Stock Value PKR', 'Locations', 'Search name / SKU...', 'All Locations', 'All Products', 'Hide Zero Stock', 'Show Zero Stock'] as $text) {
            $this->assertStringContainsString($text, $index);
        }
        $this->assertStringNotContainsString('Summary Cards', $index);

        // Ultra compact table: saare columns, S.No, alternating rows, Edit.
        foreach (['S.No', 'Product', 'SKU', 'Quantity', 'Value', 'Status', 'Action', 'In Stock', 'Low Stock', 'Out of Stock'] as $column) {
            $this->assertStringContainsString($column, $list);
        }
        $this->assertStringContainsString('px-3 py-1', $list);
        $this->assertStringContainsString('even:bg-[#eef6f3]', $list);
        $this->assertStringContainsString("route('stocks.edit'", $list);
        $this->assertStringContainsString('displayUnit()', $list);
    }
}
