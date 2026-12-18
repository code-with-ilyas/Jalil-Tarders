<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Sale;
use App\Models\ShopOrder;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopOrderReportsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private User $driver1;
    private User $driver2;
    private Customer $shop1;
    private Customer $shop2;
    private Location $location;
    private Product $coke;
    private Product $lays;
    private Product $sprite;
    private int $orderSeq = 0;
    private int $saleSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant  = $this->makeTenant();
        $this->admin   = $this->makeTenantUser($this->tenant);
        $this->driver1 = $this->makeTenantUser($this->tenant, 'Driver');
        $this->driver1->update(['name' => 'Ahmed Raza']);
        $this->driver2 = $this->makeTenantUser($this->tenant, 'Driver');
        $this->driver2->update(['name' => 'Bilal Hussain']);

        $this->shop1 = $this->makeShop($this->tenant, 'Al-Madina General Store', 'Main Bazaar');
        $this->shop2 = $this->makeShop($this->tenant, 'Bismillah Karyana', 'Railway Road');

        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        $this->coke   = $this->makeProduct('Coca-Cola 1.5L', 'CC-1', 180);
        $this->lays   = $this->makeProduct('Lays Masala 34g', 'LY-1', 50);
        $this->sprite = $this->makeProduct('Sprite 500ml', 'SP-1', 90);
    }

    private function makeShop(Tenant $tenant, string $name, string $area): Customer
    {
        return Customer::create([
            'tenant_id' => $tenant->id,
            'name'      => $name,
            'phone'     => '03001234567',
            'area'      => $area,
            'type'      => 'retail',
            'is_active' => true,
        ]);
    }

    private function makeProduct(string $name, string $sku, float $retail): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => $sku,
            'unit'           => 'pcs',
            'wholesale_unit' => 'box',
            'category'       => 'General',
            'is_active'      => true,
        ]);
        ProductPrice::create(['product_id' => $product->id, 'type' => 'retail', 'price' => $retail]);

        return $product;
    }

    /**
     * Order seed karein. $items: [[Product, qty, price], ...]
     * $attrs: status, driver_id, customer_id, source, converted (bool), created_at (Carbon)
     */
    private function makeOrder(array $items, array $attrs = []): ShopOrder
    {
        $this->orderSeq++;

        $total = 0;
        foreach ($items as [$product, $qty, $price]) {
            $total += $qty * $price;
        }

        $order = ShopOrder::create([
            'tenant_id'   => $attrs['tenant_id'] ?? $this->tenant->id,
            'order_no'    => 'ORD-' . str_pad((string) $this->orderSeq, 4, '0', STR_PAD_LEFT),
            'customer_id' => $attrs['customer_id'] ?? $this->shop1->id,
            'driver_id'   => $attrs['driver_id'] ?? null,
            'source'      => $attrs['source'] ?? (($attrs['driver_id'] ?? null) ? 'driver' : 'office'),
            'status'      => $attrs['status'] ?? ShopOrder::STATUS_PENDING,
            'total'       => $total,
            'created_by'  => $this->admin->id,
        ]);

        foreach ($items as [$product, $qty, $price]) {
            $order->items()->create([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'qty'          => $qty,
                'price'        => $price,
                'total'        => $qty * $price,
            ]);
        }

        if (!empty($attrs['converted'])) {
            $this->saleSeq++;
            $sale = Sale::create([
                'tenant_id'    => $order->tenant_id,
                'invoice_no'   => 'INV-TEST-' . $this->saleSeq,
                'customer_id'  => $order->customer_id,
                'location_id'  => $this->location->id,
                'type'         => 'retail',
                'total_amount' => $total,
                'paid_amount'  => 0,
                'due_amount'   => $total,
                'created_by'   => $this->admin->id,
            ]);
            $order->update(['converted_sale_id' => $sale->id]);
        }

        if (!empty($attrs['created_at'])) {
            $order->forceFill(['created_at' => $attrs['created_at'], 'updated_at' => $attrs['created_at']])->save();
        }

        return $order->fresh();
    }

    /** Reports ke liye mukammal scenario — hisab test comments mein hai. */
    private function seedReportScenario(): void
    {
        $lastMonth = Carbon::now()->subMonthNoOverflow()->startOfMonth()->addDays(2)->setTime(11, 0);

        // O1: driver1, shop1, delivered + converted — 10*180 + 20*50 = 2800
        $this->makeOrder(
            [[$this->coke, 10, 180], [$this->lays, 20, 50]],
            ['driver_id' => $this->driver1->id, 'customer_id' => $this->shop1->id, 'status' => ShopOrder::STATUS_DELIVERED, 'converted' => true]
        );
        // O2: driver1, shop1, pending — 5*180 = 900
        $this->makeOrder(
            [[$this->coke, 5, 180]],
            ['driver_id' => $this->driver1->id, 'customer_id' => $this->shop1->id, 'status' => ShopOrder::STATUS_PENDING]
        );
        // O3: driver1, shop2, cancelled — 10*50 = 500 (value mein shamil nahi)
        $this->makeOrder(
            [[$this->lays, 10, 50]],
            ['driver_id' => $this->driver1->id, 'customer_id' => $this->shop2->id, 'status' => ShopOrder::STATUS_CANCELLED]
        );
        // O4: driver2, shop2, confirmed — 30*90 + 2*180 = 3060
        $this->makeOrder(
            [[$this->sprite, 30, 90], [$this->coke, 2, 180]],
            ['driver_id' => $this->driver2->id, 'customer_id' => $this->shop2->id, 'status' => ShopOrder::STATUS_CONFIRMED]
        );
        // O5: office, shop1, delivered — 10*90 = 900
        $this->makeOrder(
            [[$this->sprite, 10, 90]],
            ['customer_id' => $this->shop1->id, 'status' => ShopOrder::STATUS_DELIVERED]
        );
        // O6: driver2, shop1, delivered, pichle mahine — 1*180 = 180
        $this->makeOrder(
            [[$this->coke, 1, 180]],
            ['driver_id' => $this->driver2->id, 'customer_id' => $this->shop1->id, 'status' => ShopOrder::STATUS_DELIVERED, 'created_at' => $lastMonth]
        );
    }

    // ── Dashboard cards ──────────────────────────────────────────

    public function test_dashboard_shop_order_cards_counts(): void
    {
        $this->makeOrder([[$this->coke, 10, 180]], ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING]);   // 1800 pending aaj
        $this->makeOrder([[$this->lays, 20, 50]], ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING]);    // 1000 pending aaj
        $this->makeOrder([[$this->sprite, 10, 90]], ['status' => ShopOrder::STATUS_DISPATCHED]);                                    // 900 dispatch aaj
        $this->makeOrder([[$this->coke, 5, 180]], ['status' => ShopOrder::STATUS_DELIVERED]);                                       // 900 delivered aaj
        $this->makeOrder([[$this->lays, 4, 50]], ['status' => ShopOrder::STATUS_CANCELLED]);                                        // 200 cancelled aaj (value se bahar)

        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('shopOrders', function ($cards) {
            return $cards !== null
                && $cards['pending'] === 2
                && $cards['todayCount'] === 5
                && abs($cards['todayValue'] - 4600) < 0.01       // 1800+1000+900+900 (cancelled 200 bahar)
                && $cards['dispatched'] === 1
                && abs($cards['monthValue'] - 4600) < 0.01
                && abs($cards['monthDeliveredValue'] - 900) < 0.01;
        });
        $response->assertSee('Naye Orders');
        $response->assertSee('Action chahiye — confirm karein');
    }

    public function test_dashboard_cards_hidden_without_permission(): void
    {
        $shopkeeper = $this->makeTenantUser($this->tenant, 'Shopkeeper');

        $this->actingAs($shopkeeper)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('shopOrders', fn ($cards) => $cards === null);
    }

    public function test_dashboard_cards_hidden_when_module_off(): void
    {
        $tenant2 = $this->makeTenant('module-off-tenant');
        $tenant2->update(['enabled_modules' => ['inventory', 'pos']]);
        $admin2 = $this->makeTenantUser($tenant2);

        $this->actingAs($admin2)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('shopOrders', fn ($cards) => $cards === null);
    }

    // ── Reports aggregates ───────────────────────────────────────

    public function test_reports_summary_and_conversion(): void
    {
        $this->seedReportScenario();

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'all']));

        $response->assertOk();
        $response->assertViewHas('summary', function ($s) {
            return $s['total_orders'] === 6
                && abs($s['total_value'] - 7840) < 0.01        // 2800+900+3060+900+180
                && abs($s['delivered_value'] - 3880) < 0.01    // 2800+900+180
                && $s['delivered_count'] === 3
                && $s['converted'] === 1
                && abs($s['conversion_pct'] - 20.0) < 0.01     // 1 / 5 non-cancelled
                && $s['cancelled'] === 1;
        });
    }

    public function test_reports_driver_wise_rows_and_office_row(): void
    {
        $this->seedReportScenario();

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'all']));

        $response->assertViewHas('driverRows', function ($rows) {
            if (count($rows) !== 3) {
                return false;
            }
            // Value ke hisab se sort: driver1 3700, driver2 3240, office 900
            [$d1, $d2, $office] = $rows;

            return $d1['name'] === 'Ahmed Raza'
                && $d1['orders'] === 3 && $d1['delivered'] === 1 && $d1['cancelled'] === 1
                && abs($d1['value'] - 3700) < 0.01            // cancelled 500 bahar
                && abs($d1['avg'] - 1850) < 0.01              // 3700 / 2 non-cancelled
                && $d1['converted'] === 1
                && $d2['name'] === 'Bilal Hussain'
                && $d2['orders'] === 2 && $d2['delivered'] === 1 && $d2['cancelled'] === 0
                && abs($d2['value'] - 3240) < 0.01
                && abs($d2['avg'] - 1620) < 0.01
                && $d2['converted'] === 0
                && $office['name'] === 'Office (phone orders)'
                && $office['orders'] === 1 && $office['delivered'] === 1
                && abs($office['value'] - 900) < 0.01;
        });
    }

    public function test_reports_shop_wise_rows(): void
    {
        $this->seedReportScenario();

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'all']));

        $response->assertViewHas('shopRows', function ($rows) {
            if (count($rows) !== 2) {
                return false;
            }
            [$s1, $s2] = $rows;

            return $s1['name'] === 'Al-Madina General Store'
                && $s1['area'] === 'Main Bazaar'
                && $s1['orders'] === 4 && $s1['delivered'] === 3 && $s1['cancelled'] === 0
                && abs($s1['value'] - 4780) < 0.01            // 2800+900+900+180
                && $s1['last_order'] !== null && $s1['last_order']->isToday()
                && $s2['name'] === 'Bismillah Karyana'
                && $s2['orders'] === 2 && $s2['delivered'] === 0 && $s2['cancelled'] === 1
                && abs($s2['value'] - 3060) < 0.01;           // cancelled 500 bahar
        });
    }

    public function test_reports_product_demand_excludes_cancelled(): void
    {
        $this->seedReportScenario();

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'all']));

        $response->assertViewHas('productRows', function ($rows) {
            if (count($rows) !== 3) {
                return false;
            }
            // Qty ke hisab se: Sprite 40, Lays 20, Coke 18
            [$sprite, $lays, $coke] = $rows;

            return $sprite['name'] === 'Sprite 500ml' && $sprite['sku'] === 'SP-1'
                && abs($sprite['qty'] - 40) < 0.01 && $sprite['orders'] === 2
                && abs($sprite['value'] - 3600) < 0.01
                && $lays['name'] === 'Lays Masala 34g'
                && abs($lays['qty'] - 20) < 0.01               // cancelled order ke 10 shamil nahi
                && $lays['orders'] === 1
                && abs($lays['value'] - 1000) < 0.01
                && $coke['name'] === 'Coca-Cola 1.5L'
                && abs($coke['qty'] - 18) < 0.01 && $coke['orders'] === 4
                && abs($coke['value'] - 3240) < 0.01;
        });
    }

    // ── Date filters ─────────────────────────────────────────────

    public function test_reports_date_presets_filter_orders(): void
    {
        $this->seedReportScenario();

        // Aaj: pichle mahine wala O6 bahar
        $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'today']))
            ->assertViewHas('summary', fn ($s) => $s['total_orders'] === 5 && abs($s['total_value'] - 7660) < 0.01);

        // Is Mahina (default): O6 bahar
        $this->actingAs($this->admin)
            ->get(route('shop-orders.reports'))
            ->assertViewHas('summary', fn ($s) => $s['total_orders'] === 5);

        // Pichla Mahina: sirf O6
        $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'last_month']))
            ->assertViewHas('summary', fn ($s) => $s['total_orders'] === 1 && abs($s['total_value'] - 180) < 0.01);
    }

    public function test_reports_custom_date_range(): void
    {
        $this->seedReportScenario();

        $lastMonth = Carbon::now()->subMonthNoOverflow();
        $from = $lastMonth->copy()->startOfMonth()->toDateString();
        $to   = $lastMonth->copy()->startOfMonth()->addDays(4)->toDateString();

        $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'custom', 'from' => $from, 'to' => $to]))
            ->assertViewHas('summary', fn ($s) => $s['total_orders'] === 1 && abs($s['total_value'] - 180) < 0.01);
    }

    // ── CSV export ───────────────────────────────────────────────

    public function test_csv_export_drivers(): void
    {
        $this->seedReportScenario();

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports.export', ['type' => 'drivers', 'range' => 'all']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Driver,"Kul Orders",Delivered,Cancelled', $csv);
        $this->assertStringContainsString('"Ahmed Raza",3,1,1,3700.00,1850.00,1', $csv);
        $this->assertStringContainsString('"Office (phone orders)",1,1,0,900.00,900.00,0', $csv);
    }

    public function test_csv_export_shops_and_products(): void
    {
        $this->seedReportScenario();

        $shops = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports.export', ['type' => 'shops', 'range' => 'all']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Shop,Area,"Kul Orders"', $shops);
        $this->assertStringContainsString('"Al-Madina General Store","Main Bazaar",4,3,0,4780.00', $shops);

        $products = $this->actingAs($this->admin)
            ->get(route('shop-orders.reports.export', ['type' => 'products', 'range' => 'all']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Product,SKU,"Kul Qty","Kitni Dafa Order Hua"', $products);
        $this->assertStringContainsString('"Sprite 500ml",SP-1,40.00,2,3600.00', $products);
    }

    // ── Permission / module / tenant isolation ───────────────────

    public function test_reports_require_view_permission(): void
    {
        $shopkeeper = $this->makeTenantUser($this->tenant, 'Shopkeeper');

        $this->actingAs($shopkeeper)->get(route('shop-orders.reports'))->assertForbidden();
        $this->actingAs($shopkeeper)->get(route('shop-orders.reports.export', ['type' => 'drivers']))->assertForbidden();
    }

    public function test_reports_blocked_when_module_off(): void
    {
        $tenant2 = $this->makeTenant('module-off-reports');
        $tenant2->update(['enabled_modules' => ['inventory', 'pos']]);
        $admin2 = $this->makeTenantUser($tenant2);

        $this->actingAs($admin2)->get(route('shop-orders.reports'))->assertForbidden();
        $this->actingAs($admin2)->get(route('shop-orders.reports.export', ['type' => 'drivers']))->assertForbidden();
    }

    public function test_reports_tenant_isolation(): void
    {
        $this->seedReportScenario();

        // Doosra tenant: apna order (value 9999) — pehle tenant ki report mein nahi ana chahiye
        $tenant2 = $this->makeTenant('tenant-two');
        $shop2   = $this->makeShop($tenant2, 'Doosri Shop', 'Other Area');
        $this->makeOrder(
            [[$this->coke, 1, 9999]],
            ['tenant_id' => $tenant2->id, 'customer_id' => $shop2->id, 'status' => ShopOrder::STATUS_DELIVERED]
        );

        $this->actingAs($this->admin)
            ->get(route('shop-orders.reports', ['range' => 'all']))
            ->assertViewHas('summary', fn ($s) => $s['total_orders'] === 6 && abs($s['total_value'] - 7840) < 0.01)
            ->assertDontSee('Doosri Shop');

        // Dashboard par bhi doosre tenant ka order count nahi hona chahiye
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertViewHas('shopOrders', fn ($cards) => $cards['todayCount'] === 5);
    }

    // ── Aging badge ──────────────────────────────────────────────

    public function test_aging_badge_on_board_for_old_pending_order(): void
    {
        $this->makeOrder(
            [[$this->coke, 2, 180]],
            ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING, 'created_at' => now()->subDays(2)->subHours(3)]
        );

        $response = $this->actingAs($this->admin)->get(route('shop-orders.index'));

        $response->assertOk();
        $response->assertSee('2 Din Purana');
        $response->assertSee('1 order 1+ din purane hain');
        $response->assertViewHas('summary', fn ($s) => $s['pendingAging'] === 1);
    }

    public function test_aging_badge_one_plus_day_and_not_for_fresh(): void
    {
        $this->makeOrder(
            [[$this->coke, 1, 180]],
            ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING, 'created_at' => now()->subHours(25)]
        );

        $this->actingAs($this->admin)
            ->get(route('shop-orders.index'))
            ->assertSee('1+ Din Purana')
            ->assertDontSee('2 Din Purana');
    }

    public function test_no_aging_badge_for_fresh_pending_order(): void
    {
        $this->makeOrder(
            [[$this->coke, 1, 180]],
            ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING]
        );

        $this->actingAs($this->admin)
            ->get(route('shop-orders.index'))
            ->assertDontSee('Din Purana')
            ->assertViewHas('summary', fn ($s) => $s['pendingAging'] === 0);
    }

    public function test_live_payload_includes_aging_count_and_badge(): void
    {
        $old = $this->makeOrder(
            [[$this->coke, 1, 180]],
            ['driver_id' => $this->driver1->id, 'status' => ShopOrder::STATUS_PENDING, 'created_at' => now()->subDays(3)]
        );

        $response = $this->actingAs($this->admin)
            ->get(route('shop-orders.live', ['after_id' => 0]));

        $response->assertOk();
        $response->assertJsonPath('pending_aging_count', 1);
        $response->assertJsonPath('new_orders.0.aging_badge', '⏰ 3 Din Purana');
        $this->assertSame($old->id, $response->json('new_orders.0.id'));
    }
}
