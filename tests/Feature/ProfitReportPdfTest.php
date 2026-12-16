<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfitReportPdfTest extends TestCase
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

    public function test_profit_pdf_downloads_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('reports.profit.pdf', ['range' => 'month']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_profit_print_page_renders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.profit.print', ['range' => 'month']))
            ->assertOk()
            ->assertSee('Profit Report');
    }

    public function test_profit_pdf_forbidden_without_profit_permission(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);
        $user->givePermissionTo('view reports');

        $this->actingAs($user)
            ->get(route('reports.profit.pdf'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('reports.profit.print'))
            ->assertForbidden();
    }

    public function test_profit_index_still_renders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.profit.index'))
            ->assertOk()
            ->assertSee('Profit Report');
    }
}
