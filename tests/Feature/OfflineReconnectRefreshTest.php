<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Reconnect-refresh fix (2026-12-20, user-approved):
 *
 * Pehle page khula ho, net wapas aa jaye aur offline queue KHALI ho to
 * device fresh bootstrap snapshot download nahi karta tha — online mein
 * daali gayi nayi entries (stock/products/prices) agla page khulne tak
 * offline device par nahi aati theen. Fix: `online` event (aur tab
 * dobara visible hone) par `refreshOnReconnect()` chalta hai — pending
 * ops hon to sync, warna bootstrap refresh (30s throttle ke sath).
 *
 * JS behavior Pest mein run nahi hota, is liye Phase 4 ke pattern par
 * static wiring assertions + server-side freshness test (reconnect par
 * jo bootstrap payload aata hai us mein nayi entries mojood hoti hain).
 * Asal browser behavior headless-Chrome offline emulation se verify
 * kiya gaya (PR description dekhen).
 */
class OfflineReconnectRefreshTest extends TestCase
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
        $this->admin  = $this->makeTenantUser($this->tenant);

        $this->location = Location::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Warehouse',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        SiteSetting::setMainOfflineEnabled(true);
        $modules   = Tenant::defaultModules();
        $modules[] = 'offline';
        $this->tenant->update(['enabled_modules' => $modules]);
        $this->tenant->refresh();
    }

    private function makeProduct(string $name, float $retail): Product
    {
        $product = Product::create([
            'tenant_id'      => $this->tenant->id,
            'name'           => $name,
            'sku'            => 'SKU-' . uniqid(),
            'unit'           => 'pcs',
            'wholesale_unit' => 'carton',
            'is_active'      => true,
        ]);
        $product->prices()->create(['type' => 'retail', 'price' => $retail]);
        $product->prices()->create(['type' => 'wholesale', 'price' => $retail]);

        return $product;
    }

    private function setStock(Product $product, float $qty): void
    {
        Stock::updateOrCreate(
            ['location_id' => $this->location->id, 'product_id' => $product->id],
            ['tenant_id' => $this->tenant->id, 'quantity' => $qty, 'reserved_quantity' => 0]
        );
    }

    // ── Server-side: reconnect par aane wala bootstrap taaza hota hai ──

    public function test_bootstrap_after_new_online_entries_carries_them(): void
    {
        $old = $this->makeProduct('Purana Product', 100);
        $this->setStock($old, 100);

        // Device ka pehla snapshot (100 stock)
        $first = $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->json();

        $this->assertContains($old->id, collect($first['products'])->pluck('id')->all());

        // Online mein nayi entries: naya product + stock 100 -> 200
        $new = $this->makeProduct('Naya Product', 250);
        $this->setStock($new, 40);
        $this->setStock($old, 200);

        // Reconnect par refreshOnReconnect jo bootstrap lata hai:
        $fresh = $this->actingAs($this->admin)
            ->getJson(route('offline.bootstrap'))
            ->assertOk()
            ->json();

        $productIds = collect($fresh['products'])->pluck('id')->all();
        $this->assertContains($new->id, $productIds, 'Naya product reconnect refresh mein aana chahiye');

        $oldStock = collect($fresh['stock'])->firstWhere('product_id', $old->id);
        $this->assertSame(200.0, (float) $oldStock['quantity'], 'Naya stock (200) refresh mein aana chahiye');

        $newStock = collect($fresh['stock'])->firstWhere('product_id', $new->id);
        $this->assertSame(40.0, (float) $newStock['quantity']);
    }

    // ── Client wiring: main offline ─────────────────────────────────────

    public function test_main_client_refreshes_bootstrap_on_reconnect_with_empty_queue(): void
    {
        $js = file_get_contents(public_path('js/main-offline.js'));

        // Reconnect helper mojood hai
        $this->assertStringContainsString('async function refreshOnReconnect()', $js);

        // Khali queue par bootstrap refresh (force — 60s cooldown reconnect ko na roke)
        $this->assertStringContainsString('await refreshBootstrap(true);', $js);

        // Pending ops hon to sync wala rasta (queue ko refresh haath nahi lagata)
        $this->assertStringContainsString('if (pending.length > 0)', $js);

        // 30 second ka throttle — repeated online events spam nahi karte
        $this->assertStringContainsString('now - lastReconnectRefreshAt < 30000', $js);

        // Sync chal raha ho to refresh skip (sync khud fresh bootstrap lata hai)
        $this->assertStringContainsString('if (!navigator.onLine || !origFetch || isSyncing) return;', $js);

        // online event ab refreshOnReconnect chalata hai (sirf syncNow nahi)
        $this->assertStringContainsString("window.addEventListener('online'", $js);
        $this->assertStringContainsString('refreshOnReconnect(); }, 900)', $js);

        // Tab dobara visible ho to bhi taaza snapshot
        $this->assertStringContainsString("document.addEventListener('visibilitychange'", $js);

        // Public API mein exposed hai
        $this->assertStringContainsString('refreshOnReconnect,', $js);
    }

    // ── Client wiring: driver offline (wahi gap tha) ────────────────────

    public function test_driver_client_refreshes_bootstrap_on_reconnect_with_empty_queue(): void
    {
        $js = file_get_contents(public_path('js/driver-offline.js'));

        $this->assertStringContainsString('async function refreshOnReconnect()', $js);
        $this->assertStringContainsString('await refreshBootstrap(true);', $js);
        $this->assertStringContainsString('if (pending.length > 0)', $js);
        $this->assertStringContainsString('now - lastReconnectRefreshAt < 30000', $js);
        $this->assertStringContainsString('if (!navigator.onLine || isSyncing) return;', $js);
        $this->assertStringContainsString("window.addEventListener('online'", $js);
        $this->assertStringContainsString('refreshOnReconnect();', $js);
        $this->assertStringContainsString("document.addEventListener('visibilitychange'", $js);
        $this->assertStringContainsString('refreshOnReconnect,', $js);
    }
}
