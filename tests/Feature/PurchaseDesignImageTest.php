<?php

namespace Tests\Feature;

use Tests\TestCase;

class PurchaseDesignImageTest extends TestCase
{
    public function test_purchase_pages_match_sent_design_image(): void
    {
        foreach (['create', 'edit'] as $page) {
            $view = file_get_contents(resource_path("views/purchases/{$page}.blade.php"));

            // Poora page, white card ke andar band nahi; compact left 20% / right 80%
            $this->assertStringContainsString('.content-white { margin: 0 !important;', $view);
            $this->assertStringContainsString('grid-template-columns: minmax(250px,20%) 1fr', $view);
            // Left dark card, totals box, Cancel/Save
            $this->assertStringContainsString('bg-[#06233D]', $view);
            // Side header mein scroll nahi, saare fields bina scroll nazar ayenge
            $this->assertStringContainsString('.purchase-left-body { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; }', $view);
            $this->assertStringContainsString('>TOTAL</p>', $view);
            // Default Main Warehouse select, Add Location link nahi
            $this->assertStringContainsString('name="location_id"', $view);
            $this->assertStringContainsString("mainLocation->name ?? 'Main Warehouse'", $view);
            $this->assertStringNotContainsString('locations.create', $view);
            $this->assertStringNotContainsString('+ Add', $view);
            // Sirf ek product select, search usi dropdown ke andar, double search nahi
            $this->assertStringContainsString('pickerSearch', $view);
            $this->assertStringContainsString('filteredProducts()', $view);
            $this->assertStringNotContainsString('(search andar hai)', $view);
            $this->assertSame(1, substr_count($view, 'Product select karein...'));
            // Compact table header Action ke saath, alternating rows, 15 items fit
            $this->assertStringContainsString('>Action</th>', $view);
            $this->assertStringContainsString('nth-of-type(odd)', $view);
            $this->assertStringContainsString('purchase-sno', $view);
            // Row mein naam + Unit pill, Qty saaf box minus/plus, Price box
            $this->assertStringContainsString('purchase-unit', $view);
            $this->assertStringContainsString('purchase-qty', $view);
            $this->assertStringContainsString('incQty(row)', $view);
            $this->assertStringContainsString('decQty(row)', $view);
            $this->assertStringContainsString('purchase-plain tabular-nums', $view);
            $this->assertStringNotContainsString("— Product select karein —", $view);
            // Neeche totals bar: Total Items / Total Qty unit ke saath / Grand Total
            $this->assertStringContainsString('Total Items:', $view);
            $this->assertStringContainsString('totalQtyText()', $view);
            $this->assertStringContainsString('Grand Total: Rs', $view);
            // Extra cheezein nahi
            $this->assertStringNotContainsString('via-[#123A62]', $view);
            $this->assertStringNotContainsString('<tfoot>', $view);
            $this->assertStringNotContainsString('cotton_bag', $view);
        }
    }
}
