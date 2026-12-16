<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_entry_is_denied_when_no_code_is_configured(): void
    {
        // Koi code configured nahi — koi default code bhi nahi hona chahiye
        $this->assertFalse(SiteSetting::isPortalSecurityConfigured());

        $this->get('/login')->assertRedirect(route('portal.security'));

        $this->get(route('portal.security'))
            ->assertOk()
            ->assertSee('not configured');

        // Koi bhi code submit karen, entry nahi milegi
        $this->post(route('portal.security.verify'), ['security_code' => 'koi-bhi-code'])
            ->assertRedirect(route('portal.security'))
            ->assertSessionHas('access_denied', fn ($msg) => str_contains($msg, 'not configured'));

        $this->get('/login')->assertRedirect(route('portal.security'));
    }

    public function test_entry_works_with_db_configured_code_and_code_is_stored_hashed(): void
    {
        SiteSetting::setPortalSecurityCode('mera-secret-code-1');

        $stored = SiteSetting::portalSecurityStoredValue();
        $this->assertNotNull($stored);
        $this->assertNotSame('mera-secret-code-1', $stored);
        $this->assertTrue(Hash::check('mera-secret-code-1', $stored));

        $this->post(route('portal.security.verify'), ['security_code' => 'mera-secret-code-1'])
            ->assertRedirect(route('login'));

        $this->get('/login')->assertOk();
    }

    public function test_wrong_code_is_rejected(): void
    {
        SiteSetting::setPortalSecurityCode('sahi-code-123');

        $this->post(route('portal.security.verify'), ['security_code' => 'ghalat-code'])
            ->assertRedirect(route('portal.security'))
            ->assertSessionHas('access_denied', fn ($msg) => str_contains($msg, 'Incorrect'));

        $this->get('/login')->assertRedirect(route('portal.security'));
    }

    public function test_legacy_plaintext_code_is_accepted_once_and_upgraded_to_hash(): void
    {
        // Purani plaintext row (hashing se pehle ki)
        SiteSetting::setForTenant(null, ['portal_security_code' => 'legacy-code-9']);
        $this->assertSame('legacy-code-9', SiteSetting::portalSecurityStoredValue());

        $this->post(route('portal.security.verify'), ['security_code' => 'legacy-code-9'])
            ->assertRedirect(route('login'));

        $stored = SiteSetting::portalSecurityStoredValue();
        $this->assertNotSame('legacy-code-9', $stored);
        $this->assertTrue(Hash::check('legacy-code-9', $stored));
    }

    public function test_code_change_invalidates_existing_session(): void
    {
        SiteSetting::setPortalSecurityCode('pehla-code-1');

        $this->post(route('portal.security.verify'), ['security_code' => 'pehla-code-1'])
            ->assertRedirect(route('login'));
        $this->get('/login')->assertOk();

        SiteSetting::setPortalSecurityCode('dusra-code-2');

        $this->get('/login')->assertRedirect(route('portal.security'));
    }

    public function test_portal_code_change_route_requires_super_admin(): void
    {
        $this->seedPermissions();
        $tenant = $this->makeTenant();
        $admin  = $this->makeTenantUser($tenant);

        // Tenant Admin (view backups group mein hai) code change nahi kar sakta
        $this->actingAs($admin)
            ->post(route('admin.system-task-settings.portal-security'), [
                'portal_security_enabled' => '1',
                'portal_security_code'    => 'tenant-admin-code',
            ])
            ->assertForbidden();

        $this->assertFalse(SiteSetting::verifyPortalSecurityCode('tenant-admin-code'));

        // Super Admin kar sakta hai
        $superAdmin = $this->makeSuperAdmin();
        $this->actingAs($superAdmin)
            ->post(route('admin.system-task-settings.portal-security'), [
                'portal_security_enabled' => '1',
                'portal_security_code'    => 'super-admin-code',
            ])
            ->assertRedirect(route('admin.system-task-settings.index'));

        $this->assertTrue(SiteSetting::verifyPortalSecurityCode('super-admin-code'));
    }
}
