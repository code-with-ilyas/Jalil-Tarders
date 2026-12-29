<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseEditTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Supplier $supplier;
    private Purchase $purchase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);
        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Test Supplier',
            'phone' => '03001234567', 'is_active' => true,
        ]);
        // 10 x 100 = 1000, 400 paid, 600 due
        $this->purchase = Purchase::create([
            'tenant_id' => $this->tenant->id, 'purchase_no' => 'PUR-EDIT-1',
            'supplier_id' => $this->supplier->id, 'purchase_date' => today(),
            'items_summary' => '10pcs Test Product', 'total_amount' => 1000,
            'paid_amount' => 400, 'due_amount' => 600, 'status' => 'partial',
            'created_by' => $this->admin->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $this->purchase->id, 'product_name' => 'Test Product',
            'quantity' => 10, 'unit' => 'pcs', 'unit_price' => 100, 'total' => 1000,
        ]);
        PurchasePayment::create([
            'purchase_id' => $this->purchase->id, 'supplier_id' => $this->supplier->id,
            'amount' => 400, 'payment_method' => 'cash', 'paid_at' => today(),
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_edit_button_shows_and_edit_page_has_form_even_with_payment(): void
    {
        $this->actingAs($this->admin)->get(route('purchases.index'))
            ->assertOk()->assertSee(route('purchases.edit', $this->purchase), false)->assertSee('Edit');

        $this->actingAs($this->admin)->get(route('purchases.edit', $this->purchase))
            ->assertOk()->assertSee('Edit Purchase')->assertSee('Update Purchase')
            ->assertSee('name="supplier_id"', false)->assertSee('Test Product');
    }

    public function test_update_with_payment_recalculates_due_and_keeps_payment(): void
    {
        $this->actingAs($this->admin)->put(route('purchases.update', $this->purchase), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [['product_name' => 'Test Product', 'quantity' => 12, 'unit' => 'pcs', 'unit_price' => 100]],
        ])->assertRedirect(route('purchases.index'));

        $this->purchase->refresh();
        $this->assertEquals(1200, (float) $this->purchase->total_amount);
        $this->assertEquals(400, (float) $this->purchase->paid_amount);
        $this->assertEquals(800, (float) $this->purchase->due_amount);
        $this->assertSame('partial', $this->purchase->status);
        $this->assertSame(1, $this->purchase->payments()->count());
        $this->assertSame(1, Purchase::count());
    }

    public function test_update_total_below_paid_is_blocked(): void
    {
        $this->actingAs($this->admin)->put(route('purchases.update', $this->purchase), [
            'supplier_id' => $this->supplier->id, 'purchase_date' => today()->toDateString(),
            'items' => [['product_name' => 'Test Product', 'quantity' => 2, 'unit' => 'pcs', 'unit_price' => 100]],
        ])->assertSessionHas('error');

        $this->assertEquals(1000, (float) $this->purchase->fresh()->total_amount);
    }
}
