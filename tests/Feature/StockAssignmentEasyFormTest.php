<?php

namespace Tests\Feature;

use Tests\TestCase;

class StockAssignmentEasyFormTest extends TestCase
{
    public function test_create_page_is_easy_cart_style(): void
    {
        $blade = file_get_contents(resource_path('views/stock-assignments/create.blade.php'));

        // Small header fields
        $this->assertStringContainsString('Main Warehouse', $blade);
        $this->assertStringContainsString('name="vehicle_id"', $blade);
        $this->assertStringContainsString('name="assignment_date"', $blade);
        $this->assertStringContainsString('name="notes"', $blade);
        // Sidebar is page par nahi, Save top par
        $this->assertStringContainsString('#sidebar { display: none !important; }', $blade);
        $this->assertStringContainsString('form="assign-form"', $blade);
        // Add Product button nahi — search se add, dusra auto
        $this->assertStringNotContainsString('Add Product', $blade);
        $this->assertStringContainsString('id="product-search"', $blade);
        // POS quantity popup calculator 1-10
        $this->assertStringContainsString('id="qty-popup"', $blade);
        $this->assertStringContainsString('@for($i = 1; $i <= 10; $i++)', $blade);
        // Cart cards plus/minus + total
        $this->assertStringContainsString('changeQty', $blade);
        $this->assertStringContainsString('id="total-qty"', $blade);
    }
}
