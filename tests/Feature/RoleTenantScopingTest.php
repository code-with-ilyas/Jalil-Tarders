<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleTenantScopingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $adminA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenantA = $this->makeTenant('tenant-a');
        $this->tenantB = $this->makeTenant('tenant-b');
        $this->adminA = $this->makeTenantUser($this->tenantA);
        $this->adminB = $this->makeTenantUser($this->tenantB);
    }

    public function test_tenant_admin_created_role_belongs_to_own_tenant(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('roles.store'), [
                'name' => 'A Custom Role',
                'permissions' => ['view sales'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('roles', [
            'name' => 'A Custom Role',
            'tenant_id' => $this->tenantA->id,
        ]);
    }

    public function test_tenant_admin_sees_system_and_own_roles_but_not_other_tenant_roles(): void
    {
        Role::create(['name' => 'A Only Role', 'tenant_id' => $this->tenantA->id]);
        Role::create(['name' => 'B Only Role', 'tenant_id' => $this->tenantB->id]);

        $this->actingAs($this->adminA)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('A Only Role')
            ->assertSee('Cashier') // system role nazar aata hai
            ->assertDontSee('B Only Role');
    }

    public function test_tenant_admin_cannot_edit_or_delete_other_tenant_role(): void
    {
        $roleB = Role::create(['name' => 'B Protected Role', 'tenant_id' => $this->tenantB->id]);

        $this->actingAs($this->adminA)
            ->get(route('roles.edit', $roleB))
            ->assertForbidden();

        $this->actingAs($this->adminA)
            ->put(route('roles.update', $roleB), ['name' => 'Hacked Role'])
            ->assertForbidden();

        $this->actingAs($this->adminA)
            ->delete(route('roles.destroy', $roleB))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $roleB->id, 'name' => 'B Protected Role']);
    }

    public function test_tenant_admin_cannot_modify_system_roles(): void
    {
        $cashier = Role::where('name', 'Cashier')->firstOrFail();

        $this->actingAs($this->adminA)
            ->get(route('roles.edit', $cashier))
            ->assertForbidden();

        $this->actingAs($this->adminA)
            ->put(route('roles.update', $cashier), [
                'name' => 'Cashier',
                'permissions' => ['view backups'],
            ])
            ->assertForbidden();

        $this->actingAs($this->adminA)
            ->delete(route('roles.destroy', $cashier))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $cashier->id, 'name' => 'Cashier']);
    }

    public function test_tenant_admin_can_manage_own_role(): void
    {
        $role = Role::create(['name' => 'A Manageable Role', 'tenant_id' => $this->tenantA->id]);

        $this->actingAs($this->adminA)
            ->get(route('roles.edit', $role))
            ->assertOk();

        $this->actingAs($this->adminA)
            ->put(route('roles.update', $role), [
                'name' => 'A Manageable Role',
                'permissions' => ['view sales'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->actingAs($this->adminA)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_super_admin_can_manage_system_roles(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $cashier = Role::where('name', 'Cashier')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('roles.edit', $cashier))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->put(route('roles.update', $cashier), [
                'name' => 'Cashier',
                'permissions' => ['view sales'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertTrue($cashier->fresh()->hasPermissionTo('view sales'));
    }

    public function test_tenant_admin_cannot_assign_other_tenant_role_to_user(): void
    {
        Role::create(['name' => 'B Assignable Role', 'tenant_id' => $this->tenantB->id]);

        $this->actingAs($this->adminA)
            ->post(route('users.store'), [
                'name' => 'New Staff',
                'email' => 'staff-a@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'B Assignable Role',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'staff-a@example.com']);
    }

    public function test_tenant_admin_can_assign_system_role_to_user(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('users.store'), [
                'name' => 'New Cashier',
                'email' => 'cashier-a@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'Cashier',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'cashier-a@example.com',
            'tenant_id' => $this->tenantA->id,
        ]);
    }
}
