<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductsIndexCompactTest extends TestCase
{
    public function test_products_index_table_is_compact_with_all_columns(): void
    {
        $view = file_get_contents(resource_path('views/products/index.blade.php'));

        // Selected design: navy header, alternating rows, compact cells.
        $this->assertStringContainsString('bg-[#0A2540] text-white', $view);
        $this->assertStringContainsString('even:bg-[#eef6f3]', $view);
        $this->assertStringContainsString('px-3 py-1.5', $view);
        $this->assertStringNotContainsString('px-4 py-4', $view);

        // Saare columns aur actions waisay hi hain, kuch gayab nahi.
        foreach (['S.No', 'Product Name', 'SKU / Category', 'Current Stock', 'Cost Price', 'Retail Price', 'Wholesale Price', 'Status', 'Actions'] as $column) {
            $this->assertStringContainsString($column, $view);
        }
        $this->assertStringContainsString("route('products.show'", $view);
        $this->assertStringContainsString("route('products.edit'", $view);
        $this->assertStringContainsString("route('products.destroy'", $view);
        // S.No pagination se chalta hai (page 2 par 101 se).
        $this->assertStringContainsString('$products->firstItem() + $loop->index', $view);
    }
}
