<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductsIndexNoSidebarTest extends TestCase
{
    public function test_products_index_has_no_sidebar_and_is_full_width(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $view = file_get_contents(resource_path('views/products/index.blade.php'));

        // Sirf Products index page par sidebar nahi; baqi pages waisay hi.
        $this->assertStringContainsString("\$isProductsNoSidebarPage = request()->routeIs('products.index')", $layout);
        $this->assertStringContainsString('@unless($isProductsNoSidebarPage)', $layout);
        $this->assertStringContainsString("{{ \$isProductsNoSidebarPage ? '' : 'lg:pl-64' }}", $layout);
        $this->assertStringContainsString("'max-w-none' : 'max-w-7xl'", $layout);

        // Sidebar na ho to us ki script error na de.
        $this->assertStringContainsString('if (!sidebar || !overlay) return;', $layout);
        $this->assertStringContainsString('if (!sidebar || !overlay || !nav) return;', $layout);

        // Wapas janay ke liye Dashboard link, Add Product waisa hi.
        $this->assertStringContainsString("route('dashboard')", $view);
        $this->assertStringContainsString('Dashboard', $view);
        $this->assertStringContainsString("route('products.create')", $view);

        // Compact table aur S.No pagination waisay hi hain.
        $this->assertStringContainsString('px-3 py-1.5', $view);
        $this->assertStringContainsString('$products->firstItem() + $loop->index', $view);
        foreach (['S.No', 'Product Name', 'SKU / Category', 'Current Stock', 'Cost Price', 'Retail Price', 'Wholesale Price', 'Status', 'Actions'] as $column) {
            $this->assertStringContainsString($column, $view);
        }
    }
}
