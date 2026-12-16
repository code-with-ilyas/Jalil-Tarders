<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerStatement;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerStatementTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Customer $customer;
    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->makeTenant();
        $this->admin = $this->makeTenantUser($this->tenant);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Statement Customer',
            'type' => 'retail',
            'phone' => '03001234567',
            'is_active' => true,
        ]);
        $location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Warehouse',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Product',
            'sku' => 'TP-1',
            'unit' => 'pcs',
            'wholesale_unit' => 'box',
            'category' => 'General',
            'is_active' => true,
        ]);

        // 01 Dec: Sale 1000, counter par 400, baqaya 600
        $this->sale = Sale::create([
            'tenant_id' => $this->tenant->id,
            'invoice_no' => 'INV-STMT-1',
            'customer_id' => $this->customer->id,
            'location_id' => $location->id,
            'type' => 'retail',
            'total_amount' => 1000,
            'paid_amount' => 400,
            'due_amount' => 600,
            'created_by' => $this->admin->id,
        ]);
        $saleItem = SaleItem::create([
            'sale_id' => $this->sale->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'unit' => 'pcs',
            'unit_price' => 100,
            'total' => 1000,
        ]);
        $this->sale->forceFill(['created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00'])->save();

        // 05 Dec: Payment 250 → paid 650, baqaya 350
        $payment = Payment::create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'amount' => 250,
            'payment_method' => 'cash',
            'created_by' => $this->admin->id,
        ]);
        $payment->forceFill(['created_at' => '2026-12-05 10:00:00', 'updated_at' => '2026-12-05 10:00:00'])->save();
        $this->sale->update(['paid_amount' => 650, 'due_amount' => 350]);

        // 06 Dec: Sale return 100 → baqaya 250
        $return = SaleReturn::create([
            'tenant_id' => $this->tenant->id,
            'return_no' => 'RTN-STMT-1',
            'sale_id' => $this->sale->id,
            'customer_id' => $this->customer->id,
            'location_id' => $location->id,
            'total_return_amount' => 100,
            'refund_method' => 'udhaar',
            'created_by' => $this->admin->id,
        ]);
        SaleReturnItem::create([
            'sale_return_id' => $return->id,
            'sale_item_id' => $saleItem->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'total' => 100,
        ]);
        $return->forceFill(['created_at' => '2026-12-06 10:00:00', 'updated_at' => '2026-12-06 10:00:00'])->save();
        $this->sale->update(['due_amount' => 250]);
    }

    public function test_statement_totals_match_ledger_math(): void
    {
        $this->actingAs($this->admin)->post(route('customers.statements.store', $this->customer), [
            'period_from' => '2026-12-01',
            'period_to' => '2026-12-31',
        ])->assertRedirect();

        $statement = CustomerStatement::latest('id')->firstOrFail();

        $this->assertEquals(0, (float) $statement->opening_balance);
        $this->assertEquals(1000, (float) $statement->total_sales);
        $this->assertEquals(250, (float) $statement->total_payments);
        $this->assertEquals(100, (float) $statement->total_returns);
        $this->assertEquals(250, (float) $statement->closing_balance);
        $this->assertEquals($this->tenant->id, $statement->tenant_id);

        // Closing baqaya ledger ke due se milta hai
        $this->assertEquals(
            (float) $this->customer->sales()->sum('due_amount'),
            (float) $statement->closing_balance
        );
    }

    public function test_statement_opening_balance_for_later_period(): void
    {
        $this->actingAs($this->admin)->post(route('customers.statements.store', $this->customer), [
            'period_from' => '2026-12-05',
            'period_to' => '2026-12-31',
        ])->assertRedirect();

        $statement = CustomerStatement::latest('id')->firstOrFail();

        // 05 Dec se pehle baqaya 600 tha
        $this->assertEquals(600, (float) $statement->opening_balance);
        $this->assertEquals(250, (float) $statement->closing_balance);
    }

    public function test_statement_show_and_pdf_render(): void
    {
        $this->actingAs($this->admin)->post(route('customers.statements.store', $this->customer), [
            'period_from' => '2026-12-01',
            'period_to' => '2026-12-31',
        ]);

        $statement = CustomerStatement::latest('id')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('customer-statements.show', $statement))
            ->assertOk()
            ->assertSee('Customer Statement')
            ->assertSee('INV-STMT-1');

        $response = $this->actingAs($this->admin)
            ->get(route('customer-statements.pdf', $statement));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));

        $this->actingAs($this->admin)
            ->get(route('customer-statements.print', $statement))
            ->assertOk();
    }

    public function test_statement_tenant_isolation(): void
    {
        $this->actingAs($this->admin)->post(route('customers.statements.store', $this->customer), [
            'period_from' => '2026-12-01',
            'period_to' => '2026-12-31',
        ]);

        $statement = CustomerStatement::latest('id')->firstOrFail();

        $otherTenant = $this->makeTenant('other-tenant');
        $otherAdmin = $this->makeTenantUser($otherTenant);

        $this->actingAs($otherAdmin)
            ->get(route('customer-statements.show', $statement))
            ->assertNotFound();

        $this->actingAs($otherAdmin)
            ->get(route('customers.statements.index', $this->customer))
            ->assertNotFound();
    }

    public function test_statement_period_validation(): void
    {
        $this->actingAs($this->admin)->post(route('customers.statements.store', $this->customer), [
            'period_from' => '2026-12-31',
            'period_to' => '2026-12-01',
        ])->assertSessionHasErrors('period_to');
    }
}
