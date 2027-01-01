<?php

namespace Tests\Feature;

use Tests\TestCase;

class PurchaseDesignImageTest extends TestCase
{
    public function test_purchase_pages_match_sent_design_image(): void
    {
        foreach (['create', 'edit'] as $page) {
            $view = file_get_contents(resource_path("views/purchases/{$page}.blade.php"));

            // Poora page, white card ke andar band nahi
            $this->assertStringContainsString('.content-white { margin: 0 !important;', $view);
            $this->assertStringContainsString('grid-template-columns: minmax(280px,20%) 1fr', $view);
            // Product select-only, search dropdown ke andar
            $this->assertStringContainsString('pickerSearch', $view);
            $this->assertStringContainsString('filteredProducts()', $view);
            // Row mein naam + Unit pill, dobara product dropdown nahi
            $this->assertStringContainsString('purchase-unit', $view);
            $this->assertStringNotContainsString("— Product select karein —", $view);
            // Total Qty unit ke saath, Grand Total bar
            $this->assertStringContainsString('totalQtyText()', $view);
            $this->assertStringContainsString('Grand Total', $view);
            // Extra red line / tfoot nahi
            $this->assertStringNotContainsString('via-[#123A62]', $view);
            $this->assertStringNotContainsString('<tfoot>', $view);
        }
    }
}
