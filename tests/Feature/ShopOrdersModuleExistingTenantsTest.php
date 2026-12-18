<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopOrdersModuleExistingTenantsTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_21_000003_enable_shop_orders_for_existing_tenants.php');
    }

    public function test_existing_tenant_with_explicit_modules_gets_shop_orders_enabled(): void
    {
        $this->seedPermissions();

        // Purani shop jis ki modules list pehle se set hai (shop_orders us mein nahi)
        $tenant = Tenant::create([
            'name'            => 'Purani Shop',
            'slug'            => 'purani-shop',
            'owner_name'      => 'Owner',
            'enabled_modules' => ['inventory', 'pos', 'baqaya'],
        ]);
        $admin = $this->makeTenantUser($tenant);

        // Migration se pehle: module OFF, board band, sidebar link gayab
        $this->assertFalse($tenant->fresh()->hasModule('shop_orders'));
        $this->actingAs($admin)->get(route('shop-orders.index'))->assertStatus(403);

        $this->migration()->up();

        // Migration ke baad: module ON, board khulta hai, sidebar link nazar ata hai
        $this->assertTrue($tenant->fresh()->hasModule('shop_orders'));
        $admin = $admin->fresh();
        $this->actingAs($admin)->get(route('shop-orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Shop Orders');
    }

    public function test_tenant_with_empty_module_list_is_left_untouched(): void
    {
        $tenant = Tenant::create([
            'name'            => 'Khali List Shop',
            'slug'            => 'khali-list-shop',
            'owner_name'      => 'Owner',
            'enabled_modules' => null,
        ]);

        $this->migration()->up();

        // Khali list walon ke liye module pehle se ON samjha jata hai — list waisi ki waisi
        $this->assertNull($tenant->fresh()->enabled_modules);
        $this->assertTrue($tenant->fresh()->hasModule('shop_orders'));
    }

    public function test_tenant_already_having_shop_orders_is_not_duplicated(): void
    {
        $tenant = Tenant::create([
            'name'            => 'Nayi Shop',
            'slug'            => 'nayi-shop',
            'owner_name'      => 'Owner',
            'enabled_modules' => ['inventory', 'shop_orders'],
        ]);

        $this->migration()->up();

        $modules = $tenant->fresh()->enabled_modules;
        $this->assertSame(1, count(array_keys($modules, 'shop_orders', true)));
    }

    public function test_down_removes_shop_orders_from_module_lists(): void
    {
        $tenant = Tenant::create([
            'name'            => 'Rollback Shop',
            'slug'            => 'rollback-shop',
            'owner_name'      => 'Owner',
            'enabled_modules' => ['inventory', 'pos'],
        ]);

        $this->migration()->up();
        $this->assertContains('shop_orders', $tenant->fresh()->enabled_modules);

        $this->migration()->down();
        $this->assertNotContains('shop_orders', $tenant->fresh()->enabled_modules);
        $this->assertContains('inventory', $tenant->fresh()->enabled_modules);
    }
}
