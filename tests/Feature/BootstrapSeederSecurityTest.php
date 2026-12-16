<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SaaSBootstrapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class BootstrapSeederSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function setEnvPasswords(?string $super, ?string $client = null, ?string $azmat = null, ?string $shahid = null): void
    {
        config([
            'saas.super_admin.password'  => $super,
            'saas.client_admin.password' => $client,
            'saas.drivers.azmat.password'  => $azmat,
            'saas.drivers.shahid.password' => $shahid,
        ]);
    }

    public function test_seeder_creates_super_admin_with_env_password(): void
    {
        $this->setEnvPasswords('env-super-pass-1', 'env-client-pass-1', 'env-azmat-pass-1', 'env-shahid-pass-1');
        config(['saas.portal_security_code' => 'seed-portal-code-1']);

        $this->seed(SaaSBootstrapSeeder::class);

        $superAdmin = User::where('email', config('saas.super_admin.email'))->first();
        $this->assertNotNull($superAdmin);
        $this->assertTrue(Hash::check('env-super-pass-1', $superAdmin->password));
        $this->assertTrue($superAdmin->hasRole('Super Admin'));

        $clientAdmin = User::where('email', config('saas.client_admin.email'))->first();
        $this->assertTrue(Hash::check('env-client-pass-1', $clientAdmin->password));

        // Portal code env se hashed set ho gaya
        $this->assertTrue(SiteSetting::isPortalSecurityConfigured());
        $this->assertTrue(SiteSetting::verifyPortalSecurityCode('seed-portal-code-1'));
        $this->assertNotSame('seed-portal-code-1', SiteSetting::portalSecurityStoredValue());
    }

    public function test_rerun_without_env_password_does_not_reset_existing_password(): void
    {
        $this->setEnvPasswords('pehla-env-pass-1', 'c1', 'a1', 's1');
        $this->seed(SaaSBootstrapSeeder::class);

        $superAdmin = User::where('email', config('saas.super_admin.email'))->first();
        $superAdmin->password = 'manual-badla-hua-pass';
        $superAdmin->save();

        // Env passwords hata kar dobara seed — password reset nahi hona chahiye
        $this->setEnvPasswords(null);
        config(['saas.portal_security_code' => null]);
        $this->seed(SaaSBootstrapSeeder::class);

        $superAdmin->refresh();
        $this->assertTrue(Hash::check('manual-badla-hua-pass', $superAdmin->password));
        $this->assertFalse(Hash::check('pehla-env-pass-1', $superAdmin->password));
    }

    public function test_rerun_with_env_password_rotates_it(): void
    {
        $this->setEnvPasswords('purana-env-pass-1', 'c1', 'a1', 's1');
        $this->seed(SaaSBootstrapSeeder::class);

        $this->setEnvPasswords('naya-rotated-pass-2', 'c1', 'a1', 's1');
        $this->seed(SaaSBootstrapSeeder::class);

        $superAdmin = User::where('email', config('saas.super_admin.email'))->first();
        $this->assertTrue(Hash::check('naya-rotated-pass-2', $superAdmin->password));
    }

    public function test_dev_default_password_is_used_in_testing_when_env_missing(): void
    {
        $this->setEnvPasswords(null);

        $this->seed(SaaSBootstrapSeeder::class);

        $superAdmin = User::where('email', config('saas.super_admin.email'))->first();
        $this->assertNotNull($superAdmin);
        $this->assertTrue(Hash::check('password', $superAdmin->password));
    }

    public function test_production_seeder_without_env_password_throws(): void
    {
        $this->setEnvPasswords(null);
        config(['saas.portal_security_code' => null]);

        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/SUPER_ADMIN_PASSWORD/');

        // Seed command production mein confirmation mangta hai — seeder ko
        // seedha invoke karke us ke apne guard ko test karen
        (new SaaSBootstrapSeeder)->__invoke();
    }
}
