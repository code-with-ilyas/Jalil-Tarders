<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class UnitsCrudDuplicateStockTest extends TestCase
{
    public function test_units_crud_is_open_and_custom_units_reach_dropdowns(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/UnitController.php'));
        $this->assertStringContainsString("return view('units.create')", $controller);
        $this->assertStringContainsString('Unit::create($data)', $controller);
        $this->assertStringContainsString("return view('units.edit', compact('unit'))", $controller);
        $this->assertStringContainsString('$unit->update($data)', $controller);
        $this->assertStringContainsString('$unit->delete()', $controller);
        // Used unit delete nahi hoga.
        $this->assertStringContainsString('use ho raha hai, is liye delete nahi ho sakta', $controller);
        $this->assertStringNotContainsString('Sirf Cotton, Liters aur Pieces units hain.', $controller);

        $unit = file_get_contents(app_path('Models/Unit.php'));
        $this->assertStringContainsString('forRetail()', $unit);
        $this->assertStringContainsString('forWholesale()', $unit);

        $index = file_get_contents(resource_path('views/units/index.blade.php'));
        $this->assertStringContainsString('+ Add Unit', $index);
        $table = file_get_contents(resource_path('views/units/partials/table.blade.php'));
        $this->assertStringContainsString("route('units.edit', \$unit)", $table);
        $this->assertStringContainsString("route('units.destroy', \$unit)", $table);
    }

    public function test_products_stock_is_simple_without_duplicate_lines(): void
    {
        $view = file_get_contents(resource_path('views/products/index.blade.php'));
        // Location wali duplicate line (Main Warehouse: 10) nahi ayegi.
        $this->assertStringNotContainsString('activeStocks', $view);
        $this->assertStringNotContainsString('$st->location->name', $view);

        // 99 Pieces (0 Cotton + 99 Pieces) nahi — sirf 99 Pieces.
        $product = new Product(['unit' => 'pcs', 'wholesale_unit' => 'cotton', 'unit_size' => 120]);
        $this->assertSame('99 Pieces', $product->formatBaseQuantity(99));
        $this->assertSame('10 Cotton', (new Product(['unit' => 'cotton', 'wholesale_unit' => 'cotton']))
            ->formatBaseQuantity(10));
    }
}
