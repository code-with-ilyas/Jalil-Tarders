<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PR #12 (migration 2026_12_21_000003) ne sirf tenants ki list theek ki
 * thi. Asal shops mein primary branch ke paas bhi purani explicit list
 * hoti hai aur admin user ka branch_id set hota hai, is liye sidebar
 * link phir bhi gayab tha aur board 403 deta tha. Yeh tests usi
 * branch wale case ko cover karte hain (migration 2026_12_21_000004).
 */
class ShopOrdersModuleExistingBranchesTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_21_000004_enable_shop_orders_for_existing_branches.php');
    }

    private function makeBranchAdmin(Tenant $tenant, Branch $branch): User
    {
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $user->assignRole('Admin');

        return $user->fresh();
    }

    private function makeTenantWithBranch(array $tenantModules, ?array $branchModules, string $slug): array
    {
        $tenant = Tenant::create([
            'name'            => 'Shop ' . $slug,
            'slug'            => $slug,
            'owner_name'      => 'Owner',
            'enabled_modules' => $tenantModules,
        ]);

        $branch = Branch::create([
            'tenant_id'       => $tenant->id,
            'name'            => 'Main Branch',
            'enabled_modules' => $branchModules,
            'is_primary'      => true,
            'is_active'       => true,
        ]);

        return [$tenant, $branch];
    }

    public function test_branch_admin_gets_shop_orders_after_migration(): void
    {
        $this->seedPermissions();

        // Post-000003 state: tenant ke liye module ON, lekin branch ki
        // purani list mein shop_orders abhi bhi nahi (asal blocker)
        [$tenant, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'pos', 'baqaya', 'shop_orders'],
            ['inventory', 'pos', 'baqaya'],
            'branch-blocker-shop'
        );
        $admin = $this->makeBranchAdmin($tenant, $branch);

        // Migration se pehle: tenant ON magar branch OFF — board 403,
        // sidebar mein Shop Orders link gayab (dashboard cards tenant
        // check par hain, is liye sidebar link alag se check karte hain)
        $this->assertTrue($tenant->fresh()->hasModule('shop_orders'));
        $this->assertFalse($branch->fresh()->hasModule('shop_orders'));
        $this->actingAs($admin)->get(route('shop-orders.index'))->assertStatus(403);
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('flex items-center gap-2">Shop Orders', false);

        $this->migration()->up();

        // Migration ke baad: branch ON, board khulta hai, sidebar link ata hai
        $this->assertTrue($branch->fresh()->hasModule('shop_orders'));
        $this->assertContains('shop_orders', $branch->fresh()->enabled_modules);
        $admin = $admin->fresh();
        $this->actingAs($admin)->get(route('shop-orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('flex items-center gap-2">Shop Orders', false)
            ->assertSee('Shop Orders');
    }

    public function test_branch_already_having_shop_orders_is_not_duplicated(): void
    {
        [, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'shop_orders'],
            ['inventory', 'shop_orders'],
            'branch-nayi-shop'
        );

        $this->migration()->up();

        $modules = $branch->fresh()->enabled_modules;
        $this->assertSame(1, count(array_keys($modules, 'shop_orders', true)));
    }

    public function test_branch_with_null_module_list_is_left_untouched(): void
    {
        [$tenant, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'shop_orders'],
            null,
            'branch-null-shop'
        );

        $this->migration()->up();

        // Null list wali branch tenant ki setting follow karti hai — list waisi ki waisi
        $this->assertNull($branch->fresh()->enabled_modules);
        $this->assertTrue($branch->fresh()->hasModule('shop_orders'));
        $this->assertTrue($tenant->fresh()->hasModule('shop_orders'));
    }

    public function test_branch_with_empty_module_list_follows_tenant(): void
    {
        $this->seedPermissions();

        [$tenant, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'shop_orders'],
            [],
            'branch-khali-shop'
        );
        $admin = $this->makeBranchAdmin($tenant, $branch);

        // Khali list ([]) null ki tarah hai: branch tenant ko follow
        // karti hai, is liye tenant ON ho to module branch par bhi ON
        $this->assertTrue($branch->fresh()->hasModule('shop_orders'));
        $this->actingAs($admin)->get(route('shop-orders.index'))->assertOk();

        $this->migration()->up();

        // Migration khali list ko haath nahi lagati
        $this->assertSame([], $branch->fresh()->enabled_modules);
        $this->assertTrue($branch->fresh()->hasModule('shop_orders'));
    }

    public function test_down_removes_shop_orders_from_branch_lists(): void
    {
        [, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'pos', 'shop_orders'],
            ['inventory', 'pos'],
            'branch-rollback-shop'
        );

        $this->migration()->up();
        $this->assertContains('shop_orders', $branch->fresh()->enabled_modules);

        $this->migration()->down();
        $this->assertNotContains('shop_orders', $branch->fresh()->enabled_modules);
        $this->assertContains('inventory', $branch->fresh()->enabled_modules);
    }

    public function test_tenant_module_off_still_blocks_even_after_branch_migration(): void
    {
        $this->seedPermissions();

        // Super Admin ne tenant ke liye module OFF rakha hai (explicit
        // list mein shop_orders nahi) — branch list mein shamil hona
        // akela module ON nahi kar sakta, tenant gate pehle lagta hai
        [$tenant, $branch] = $this->makeTenantWithBranch(
            ['inventory', 'pos'],
            ['inventory', 'pos'],
            'branch-tenant-off-shop'
        );
        $admin = $this->makeBranchAdmin($tenant, $branch);

        $this->migration()->up();

        $this->assertContains('shop_orders', $branch->fresh()->enabled_modules);
        $this->assertFalse($tenant->fresh()->hasModule('shop_orders'));
        $this->assertFalse($branch->fresh()->hasModule('shop_orders'));
        $this->actingAs($admin->fresh())->get(route('shop-orders.index'))->assertStatus(403);
    }
}
