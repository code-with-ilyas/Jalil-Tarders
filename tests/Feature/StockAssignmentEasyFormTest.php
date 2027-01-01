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
        $this->assertStringContainsString('Stock Assignment', $blade);
        // Header dono areas ek area mein, page scroll nahi cart scroll
        $this->assertStringNotContainsString('<x-slot name="header">', $blade);
        $this->assertStringContainsString('html, body { overflow: hidden !important;', $blade);
        $this->assertStringContainsString('#items-container { flex: 1; min-height: 0; overflow-y: auto; }', $blade);
        // Product dropdown: saare products, search andar, field select-only
        $this->assertStringContainsString('id="product-select" readonly', $blade);
        $this->assertStringContainsString('function renderProductList()', $blade);
        // Add Product button nahi — search se add, dusra auto
        $this->assertStringNotContainsString('Add Product', $blade);
        $this->assertStringContainsString('id="product-search"', $blade);
        // POS quantity popup calculator 1-10
        $this->assertStringContainsString('id="qty-popup"', $blade);
        $this->assertStringContainsString('@for($i = 1; $i <= 10; $i++)', $blade);
        // Cart cards plus/minus + total
        $this->assertStringContainsString('changeQty', $blade);
        $this->assertStringContainsString('id="total-qty"', $blade);
        // Compact: left header 20% right cart 80%, topbar nahi, total price
        $this->assertStringContainsString('.sa-left { width: 20%;', $blade);
        $this->assertStringContainsString('.sa-right { width: 80%;', $blade);
        $this->assertStringContainsString('header.topbar-gold { display: none !important; }', $blade);
        $this->assertStringContainsString('id="total-price"', $blade);
    }
}
