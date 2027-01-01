<?php

namespace Tests\Feature;

use Tests\TestCase;

class CreatePagesNoScrollTest extends TestCase
{
    public function test_all_create_pages_are_compact_without_page_scroll(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        // Har .create route par compact class, Purchase/Stock Assignment
        // pehle se apnay full-page compact design mein hain.
        $this->assertStringContainsString("str_ends_with(\$createRouteName, '.create')", $layout);
        $this->assertStringContainsString("'purchases.create', 'stock-assignments.create'", $layout);
        $this->assertStringContainsString('create-compact-page', $layout);

        // Desktop par page scroll nahi, mobile par normal scroll rehta hai.
        $this->assertStringContainsString('@media (min-width: 1024px)', $layout);
        $this->assertStringContainsString('body.create-compact-page {', $layout);
        $this->assertStringContainsString('height: 100dvh;', $layout);
        $this->assertStringContainsString('overflow: hidden;', $layout);

        // Compact fields/spacing taake saare fields bina scroll nazar ayen,
        // kuch cut/hide nahi; lambay pages par sirf form area scroll hota hai.
        $this->assertStringContainsString('body.create-compact-page .content-white > div {', $layout);
        $this->assertStringContainsString('scrollbar-width: none;', $layout);
        $this->assertStringContainsString('padding-top: .42rem !important;', $layout);
        $this->assertStringContainsString('margin-top: .65rem !important;', $layout);
    }

    public function test_roles_create_permissions_fit_without_scroll(): void
    {
        $view = file_get_contents(resource_path('views/roles/create.blade.php'));

        $this->assertStringContainsString('lg:grid-cols-3 xl:grid-cols-4', $view);
        $this->assertStringContainsString('max-w-5xl', $view);
    }
}
