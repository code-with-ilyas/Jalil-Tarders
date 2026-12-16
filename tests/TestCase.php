<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests mein Vite build zaroori nahi — manifest na hone par page 500 de deta hai
        $this->withoutVite();
    }

    /**
     * Guest auth pages Portal Security code ke peeche hain (routes/auth.php).
     * Tests mein session ko verified mark karke gate pass karein.
     */
    protected function passPortalSecurity(): static
    {
        return $this->withSession([
            'portal_security_verified' => true,
            'portal_security_hash' => hash('sha256', \App\Models\SiteSetting::portalSecurityCode()),
        ]);
    }

    protected function seedPermissions(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    protected function makeTenant(string $slug = 'test-tenant'): \App\Models\Tenant
    {
        return \App\Models\Tenant::create([
            'name' => 'Tenant ' . $slug,
            'slug' => $slug,
            'owner_name' => 'Owner ' . $slug,
        ]);
    }

    protected function makeTenantUser(\App\Models\Tenant $tenant, string $role = 'Admin'): \App\Models\User
    {
        $user = \App\Models\User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user->fresh();
    }

    protected function makeSuperAdmin(): \App\Models\User
    {
        $user = \App\Models\User::factory()->create([
            'tenant_id' => null,
            'is_active' => true,
        ]);
        $user->assignRole('Super Admin');

        return $user->fresh();
    }
}
