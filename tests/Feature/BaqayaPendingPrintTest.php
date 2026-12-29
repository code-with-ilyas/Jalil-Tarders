<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaqayaPendingPrintTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
    }

    private function makeCustomerWithDue(Tenant $tenant, string $name, float $due, string $phone = '03001234567'): Customer
    {
        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'type' => 'retail',
            'phone' => $phone,
            'is_active' => true,
        ]);

        Sale::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'INV-' . $customer->id,
            'customer_id' => $customer->id,
            'location_id' => $this->location->id,
            'type' => 'retail',
            'total_amount' => $due > 0 ? $due + 400 : 1000,
            'paid_amount' => $due > 0 ? 400 : 1000,
            'due_amount' => $due,
            'created_by' => $this->admin->id,
        ]);

        return $customer;
    }

    public function test_pending_dues_print_only_pending_customers_with_name_and_total(): void
    {
        $this->makeCustomerWithDue($this->tenant, 'Pending Customer One', 600);
        $this->makeCustomerWithDue($this->tenant, 'Pending Customer Two', 350, '03007654321');
        $this->makeCustomerWithDue($this->tenant, 'Cleared Customer', 0);

        // Baqaya page par Print A4 button nazar aye
        $this->actingAs($this->admin)
            ->get(route('baqaya.index'))
            ->assertOk()
            ->assertSee('Print A4')
            ->assertSee(route('baqaya.print-pending'), false)
            ->assertDontSee('target="_blank" rel="noopener"', false);

        // Print mein sirf pending dues, naam ke saath; cleared nahi
        $this->actingAs($this->admin)
            ->get(route('baqaya.print-pending'))
            ->assertOk()
            ->assertSee('Pending Dues (Baqaya Udhar)')
            ->assertSee('S.No')
            ->assertSee('Pending Customer One')
            ->assertSee('Pending Customer Two')
            ->assertSee('600.00')
            ->assertSee('350.00')
            ->assertSee('950.00')
            ->assertDontSee('Cleared Customer')
            ->assertSee('window.print()', false)
            // Print/cancel ke baad khud Baqaya Udhar page par redirect,
            // print page par rukna nahi hai
            ->assertSee("window.addEventListener('afterprint'", false)
            ->assertSee('window.location.href = baqayaUrl', false)
            ->assertSee('Total Pending Dues');
    }

    public function test_pending_dues_print_respects_search_and_tenant_isolation(): void
    {
        $this->makeCustomerWithDue($this->tenant, 'Alpha Pending', 500);
        $this->makeCustomerWithDue($this->tenant, 'Beta Pending', 700);

        $otherTenant = $this->makeTenant('other-tenant');
        $this->makeCustomerWithDue($otherTenant, 'Other Account Pending', 900);

        $this->actingAs($this->admin)
            ->get(route('baqaya.print-pending', ['search' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Pending')
            ->assertDontSee('Beta Pending')
            ->assertDontSee('Other Account Pending');
    }
}
