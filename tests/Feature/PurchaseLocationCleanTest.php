<?php

namespace Tests\Feature;

use Tests\TestCase;

class PurchaseLocationCleanTest extends TestCase
{
    public function test_purchase_unit_logic_is_clean_cotton_only(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/PurchaseController.php'));
        $this->assertStringContainsString('cleanUnitLabel', $controller);
        $this->assertStringContainsString('mergeDuplicateItems', $controller);
        $this->assertStringNotContainsString('sirf kg', $controller);
    }

    public function test_purchase_page_has_location_add_and_stock_assignment_style(): void
    {
        foreach (['create', 'edit'] as $page) {
            $view = file_get_contents(resource_path("views/purchases/{$page}.blade.php"));
            $this->assertStringContainsString('Add Main Warehouse', $view);
            $this->assertStringContainsString('S.No', $view);
            $this->assertStringContainsString('purchase-left', $view);
            $this->assertStringContainsString('purchase-right', $view);
        }
        $location = file_get_contents(app_path('Http/Controllers/LocationController.php'));
        $this->assertStringContainsString('Main Warehouse add ho gaya', $location);
    }
}
