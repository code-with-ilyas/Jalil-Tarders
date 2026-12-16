<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentEditTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Customer $customer;
    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Customer',
            'type' => 'retail',
            'phone' => '03001234567',
            'is_active' => true,
        ]);
        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
    }

    private function makeSale(string $invoice, float $total, float $paidAtSale, ?string $createdAt = null): Sale
    {
        $sale = Sale::create([
            'tenant_id' => $this->tenant->id,
            'invoice_no' => $invoice,
            'customer_id' => $this->customer->id,
            'location_id' => $this->location->id,
            'type' => 'retail',
            'total_amount' => $total,
            'paid_amount' => $paidAtSale,
            'due_amount' => $total - $paidAtSale,
            'created_by' => $this->admin->id,
        ]);

        if ($createdAt) {
            $sale->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        return $sale;
    }

    private function makePayment(float $amount, ?string $createdAt = null): Payment
    {
        $this->actingAs($this->admin)->post(route('payments.store'), [
            'customer_id' => $this->customer->id,
            'amount' => $amount,
            'payment_method' => 'cash',
        ]);

        $payment = Payment::latest('id')->firstOrFail();

        if ($createdAt) {
            $payment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        return $payment;
    }

    public function test_edit_payment_increase_reduces_baqaya(): void
    {
        $sale = $this->makeSale('INV-1', 1000, 400);
        $payment = $this->makePayment(250);

        $this->assertEquals(350, (float) $sale->fresh()->due_amount);

        $this->actingAs($this->admin)->put(route('payments.update', $payment), [
            'customer_id' => $this->customer->id,
            'amount' => 400,
            'payment_method' => 'bank',
            'reference_no' => 'TXN-9',
        ])->assertRedirect(route('payments.index'));

        $this->assertEquals(200, (float) $sale->fresh()->due_amount);
        $this->assertEquals(800, (float) $sale->fresh()->paid_amount);
        $this->assertEquals('bank', $payment->fresh()->payment_method);
        $this->assertEquals('TXN-9', $payment->fresh()->reference_no);
    }

    public function test_edit_payment_decrease_restores_baqaya(): void
    {
        $sale = $this->makeSale('INV-1', 1000, 400);
        $payment = $this->makePayment(250);

        $this->actingAs($this->admin)->put(route('payments.update', $payment), [
            'customer_id' => $this->customer->id,
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertRedirect(route('payments.index'));

        $this->assertEquals(500, (float) $sale->fresh()->due_amount);
        $this->assertEquals(500, (float) $sale->fresh()->paid_amount);
    }

    public function test_edit_payment_reallocates_fifo_across_sales(): void
    {
        $sale1 = $this->makeSale('INV-1', 500, 0, '2026-12-01 10:00:00');
        $sale2 = $this->makeSale('INV-2', 500, 100, '2026-12-02 10:00:00');
        $payment = $this->makePayment(600, '2026-12-03 10:00:00');

        // FIFO: pehle sale1 mukammal, phir sale2 ko 100
        $this->assertEquals(0, (float) $sale1->fresh()->due_amount);
        $this->assertEquals(300, (float) $sale2->fresh()->due_amount);

        $this->actingAs($this->admin)->put(route('payments.update', $payment), [
            'customer_id' => $this->customer->id,
            'amount' => 300,
            'payment_method' => 'cash',
        ])->assertRedirect(route('payments.index'));

        // Ab 300 sirf sale1 ko jayega; sale2 ka counter payment (100) barqarar
        $this->assertEquals(300, (float) $sale1->fresh()->paid_amount);
        $this->assertEquals(200, (float) $sale1->fresh()->due_amount);
        $this->assertEquals(100, (float) $sale2->fresh()->paid_amount);
        $this->assertEquals(400, (float) $sale2->fresh()->due_amount);
    }

    public function test_edit_payment_amount_must_be_positive(): void
    {
        $this->makeSale('INV-1', 1000, 400);
        $payment = $this->makePayment(250);

        $this->actingAs($this->admin)->put(route('payments.update', $payment), [
            'customer_id' => $this->customer->id,
            'amount' => 0,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('amount');
    }

    public function test_cross_tenant_payment_edit_is_blocked(): void
    {
        $this->makeSale('INV-1', 1000, 400);
        $payment = $this->makePayment(250);

        $otherTenant = $this->makeTenant('other-tenant');
        $otherAdmin = $this->makeTenantUser($otherTenant);

        $this->actingAs($otherAdmin)->put(route('payments.update', $payment), [
            'customer_id' => $this->customer->id,
            'amount' => 999,
            'payment_method' => 'cash',
        ])->assertNotFound();

        $this->assertEquals(250, (float) $payment->fresh()->amount);
    }
}
