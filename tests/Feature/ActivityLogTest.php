<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
    }

    private function makeLog(Tenant $tenant, string $recordId, string $action = 'created'): ActivityLog
    {
        return ActivityLog::create([
            'tenant_id' => $tenant->id,
            'model_type' => 'App\\Models\\Sale',
            'record_id' => $recordId,
            'action' => $action,
            'causer_id' => $this->admin->id,
            'causer_name' => $this->admin->name,
            'new_values' => ['total_amount' => 1000],
        ]);
    }

    public function test_activity_log_page_renders_for_admin(): void
    {
        $this->makeLog($this->tenant, '501');

        $this->actingAs($this->admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Activity Log')
            ->assertSee('#501');
    }

    public function test_tenant_isolation_holds(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');

        $this->makeLog($this->tenant, '501');
        $this->makeLog($otherTenant, '999');

        $this->actingAs($this->admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('#501')
            ->assertDontSee('#999');
    }

    public function test_action_filter_works(): void
    {
        $this->makeLog($this->tenant, '501', 'created');
        $this->makeLog($this->tenant, '502', 'deleted');

        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['action' => 'deleted']))
            ->assertOk()
            ->assertSee('#502')
            ->assertDontSee('#501');
    }

    public function test_user_without_view_users_permission_is_forbidden(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);
        $user->givePermissionTo('view sales');

        $this->actingAs($user)
            ->get(route('activity-logs.index'))
            ->assertForbidden();
    }
}
