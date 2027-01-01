<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocationsNewAddTest extends TestCase
{
    public function test_add_new_opens_empty_create_form(): void
    {
        $create = file_get_contents(resource_path('views/locations/create.blade.php'));
        $this->assertStringContainsString('Add New Location', $create);
        $this->assertStringContainsString("old('name')", $create);
        $this->assertStringNotContainsString('$mainLocation', $create);
        $this->assertStringContainsString('name="type"', $create);
        $this->assertStringContainsString('name="warehouse_id"', $create);
        $this->assertStringContainsString('name="is_active"', $create);

        $index = file_get_contents(resource_path('views/locations/index.blade.php'));
        $this->assertStringContainsString('+ Add New Location', $index);
        $this->assertStringContainsString('locations.create', $index);
    }

    public function test_store_always_creates_new_location_record(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/LocationController.php'));
        $this->assertStringContainsString('Location::create([', $controller);
        $this->assertStringContainsString('Location add ho gaya.', $controller);
        // Purani Main Warehouse update/overwrite wala hisaab khatam
        $this->assertStringNotContainsString('$main->update', $controller);
        $this->assertStringNotContainsString('Main Warehouse add ho gaya', $controller);
    }
}
