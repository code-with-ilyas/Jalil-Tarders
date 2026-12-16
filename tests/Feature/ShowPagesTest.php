<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowPagesTest extends TestCase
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

    public function test_product_show_page_renders(): void
    {
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Product',
            'sku' => 'TP-1',
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'category' => 'General',
            'is_active' => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => 100]);
        $product->prices()->create(['type' => 'wholesale', 'price' => 80]);

        $this->actingAs($this->admin)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Test Product');
    }

    public function test_customer_show_page_renders(): void
    {
        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Customer',
            'type' => 'retail',
            'phone' => '03001234567',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Test Customer');
    }

    public function test_user_show_page_renders(): void
    {
        $user = $this->makeTenantUser($this->tenant, 'Cashier');

        $this->actingAs($this->admin)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee($user->name);
    }

    public function test_warehouse_show_page_renders(): void
    {
        $warehouse = Warehouse::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('warehouses.show', $warehouse))
            ->assertOk()
            ->assertSee('Main Warehouse');
    }

    public function test_vehicle_show_page_renders(): void
    {
        $vehicle = Vehicle::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Suzuki Pickup',
            'plate_number' => 'ABC-123',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Suzuki Pickup');
    }

    public function test_expense_show_page_renders(): void
    {
        $expense = Expense::create([
            'tenant_id' => $this->tenant->id,
            'title' => 'Fuel',
            'category' => 'fuel',
            'amount' => 5000,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $this->actingAs($this->admin)
            ->get(route('expenses.show', $expense))
            ->assertOk()
            ->assertSee('Fuel');
    }

    public function test_show_pages_are_tenant_isolated(): void
    {
        $otherTenant = $this->makeTenant('other-tenant');

        $otherProduct = Product::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Product',
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'is_active' => true,
        ]);

        $otherUser = $this->makeTenantUser($otherTenant, 'Cashier');

        // Dusre tenant ka product route binding par 404 (tenant scope)
        $this->actingAs($this->admin)
            ->get(route('products.show', $otherProduct))
            ->assertNotFound();

        // Dusre tenant ka user show par 403 (controller guard)
        $this->actingAs($this->admin)
            ->get(route('users.show', $otherUser))
            ->assertForbidden();
    }

    public function test_index_pages_render_with_view_links(): void
    {
        foreach (['products.index', 'customers.index', 'users.index', 'warehouses.index', 'vehicles.index', 'expenses.index', 'roles.index', 'backups.index', 'locations.index'] as $routeName) {
            $this->actingAs($this->admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_removed_show_routes_are_gone(): void
    {
        // show route nahi hai — GET par 405 (sirf PUT/DELETE usi URI par hain)
        $this->actingAs($this->admin)->get('/roles/1')->assertStatus(405);
        $this->actingAs($this->admin)->get('/locations/1')->assertStatus(405);
        $this->actingAs($this->admin)->get('/system-task-settings/1')->assertStatus(405);
    }
}
