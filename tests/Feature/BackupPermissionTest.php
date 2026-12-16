<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackupPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private User $viewer;
    private Backup $backup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        // Sirf 'view backups' wala user
        $viewerRole = Role::create(['name' => 'Backup Viewer', 'tenant_id' => $this->tenant->id]);
        $viewerRole->givePermissionTo('view backups');
        $this->viewer = $this->makeTenantUser($this->tenant, 'Backup Viewer');

        $this->backup = Backup::create([
            'tenant_id' => $this->tenant->id,
            'file_name' => 'test-backup.sql',
            'file_path' => 'backups/test-backup.sql',
            'file_size' => 1234,
        ]);
    }

    public function test_view_only_user_can_open_backups_list(): void
    {
        $this->actingAs($this->viewer)
            ->get(route('backups.index'))
            ->assertOk();

        $this->actingAs($this->viewer)
            ->get(route('backups.show', $this->backup->id))
            ->assertOk();
    }

    public function test_view_only_user_cannot_restore_delete_download_or_create(): void
    {
        $this->actingAs($this->viewer)
            ->post(route('backups.restore', $this->backup->id))
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->delete(route('backups.destroy', $this->backup->id))
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->get(route('backups.download', $this->backup->id))
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->post(route('backups.runNow'))
            ->assertForbidden();

        $this->assertDatabaseHas('backups', ['id' => $this->backup->id]);
    }

    public function test_admin_can_delete_backup(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('backups.destroy', $this->backup->id))
            ->assertRedirect(route('backups.index'));

        $this->assertDatabaseMissing('backups', ['id' => $this->backup->id]);
    }

    public function test_admin_restore_is_not_blocked_by_permission(): void
    {
        // File server par maujood nahi — permission pass hoga, phir 'file not found' error aayega (403 nahi)
        $this->actingAs($this->admin)
            ->post(route('backups.restore', $this->backup->id))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_admin_download_is_not_blocked_by_permission(): void
    {
        $this->actingAs($this->admin)
            ->get(route('backups.download', $this->backup->id))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_new_backup_permissions_exist_and_admin_has_them(): void
    {
        foreach (['create backups', 'restore backups', 'delete backups'] as $permission) {
            $this->assertTrue($this->admin->can($permission), "Admin missing {$permission}");
            $this->assertFalse($this->viewer->can($permission), "Viewer should not have {$permission}");
        }
    }
}
