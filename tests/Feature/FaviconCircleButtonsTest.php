<?php

namespace Tests\Feature;

use Tests\TestCase;

class FaviconCircleButtonsTest extends TestCase
{
    public function test_favicon_circle_route_returns_circle_clipped_svg(): void
    {
        $response = $this->get('/favicon-circle.svg');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<circle cx="32" cy="32" r="32"/>', $response->getContent());
        $this->assertStringContainsString('clip-path="url(#c)"', $response->getContent());
    }

    public function test_layouts_use_circle_favicon(): void
    {
        foreach (['layouts/app.blade.php', 'layouts/guest.blade.php'] as $view) {
            $content = file_get_contents(resource_path('views/' . $view));
            $this->assertStringContainsString("route('favicon.circle')", $content, $view);
        }
    }

    public function test_shop_orders_top_buttons_are_customer_40px_height(): void
    {
        $content = file_get_contents(resource_path('views/shop-orders/index.blade.php'));
        $this->assertStringContainsString(
            'inline-flex items-center h-10 px-5 py-2.5 rounded-xl border-2 border-transparent bg-[#00A651]',
            $content
        );
        $this->assertStringContainsString('inline-flex items-center h-10 px-5 py-2.5 rounded-xl bg-white border-2', $content);
        $this->assertStringContainsString('＋ Naya Order', $content);
    }

    public function test_no_oversized_px6_buttons_in_views(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );
        foreach ($files as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $this->assertStringNotContainsString(
                    'px-6 py-2.5',
                    file_get_contents($file->getPathname()),
                    $file->getPathname()
                );
            }
        }
    }
}
