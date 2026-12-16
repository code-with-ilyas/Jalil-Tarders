<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Bootstrap accounts (Super Admin, client Admin, drivers) + default tenant.
 *
 * SECURITY — passwords come from the environment (config/saas.php), never
 * from code:
 *  - New account: password = its env var. In local/testing only, a clearly
 *    labelled dev default is used when the env var is missing; in any other
 *    environment a missing env var throws instead of creating an account
 *    with a known password.
 *  - Existing account: the password is changed ONLY when its env var is
 *    explicitly set (that is the rotation path). Re-running this seeder
 *    with no env vars set never resets an existing password.
 */
class SaaSBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Seed Default Super Admin account
            $superAdmin = $this->seedUser(
                email: (string) config('saas.super_admin.email'),
                attributes: [
                    'name'      => (string) config('saas.super_admin.name', 'Super Admin'),
                    'tenant_id' => null,
                    'branch_id' => null,
                    'is_active' => true,
                    'is_driver' => false,
                ],
                passwordConfigKey: 'saas.super_admin.password',
                envVar: 'SUPER_ADMIN_PASSWORD',
                label: 'Super Admin',
            );
            $superAdmin->syncRoles(['Super Admin']);

            // 2. Seed Global Default Site Settings (tenant_id = null) if empty
            if (Schema::hasTable('site_settings') && SiteSetting::whereNull('tenant_id')->count() === 0) {
                SiteSetting::setForTenant(null, SiteSetting::DEFAULT_SETTINGS);
            }

            // 2b. Initial portal security code from env — only when provided
            //     AND no code is configured yet, so re-running the seeder
            //     never silently rotates the live code.
            $portalCode = config('saas.portal_security_code');
            if (is_string($portalCode) && trim($portalCode) !== ''
                && Schema::hasTable('site_settings')
                && !SiteSetting::isPortalSecurityConfigured()) {
                SiteSetting::setPortalSecurityCode(trim($portalCode));
            }

            // 3. Create Default Client Tenant for existing Jalil Traders data
            if (Schema::hasTable('tenants')) {
                $defaultTenant = Tenant::firstOrCreate(
                    ['slug' => 'jalil-traders'],
                    [
                        'name'              => 'Jalil Traders',
                        'owner_name'        => 'Jalil Traders Admin',
                        'email'             => 'info@jaliltraders.com',
                        'phone'             => '+92 300 1234567',
                        'mode'              => 'multiple',
                        'branch_limit'      => null,
                        'is_active'         => true,
                        'subscription_type' => 'lifetime',
                        'subscription_amount' => 0,
                        'subscription_starts_at' => now(),
                        'grace_days'        => 7,
                        'enabled_modules'   => Tenant::defaultModules(),
                    ]
                );

                $primaryBranch = Branch::firstOrCreate(
                    ['tenant_id' => $defaultTenant->id, 'is_primary' => true],
                    [
                        'name'            => 'Main Branch',
                        'code'            => 'MAIN-01',
                        'phone'           => $defaultTenant->phone,
                        'enabled_modules' => Tenant::defaultModules(),
                        'is_active'       => true,
                    ]
                );

                // Seed Default Client Admin account for Jalil Traders
                $clientAdmin = $this->seedUser(
                    email: (string) config('saas.client_admin.email'),
                    attributes: [
                        'name'      => (string) config('saas.client_admin.name', 'Jalil Traders Admin'),
                        'tenant_id' => $defaultTenant->id,
                        'branch_id' => $primaryBranch->id,
                        'is_active' => true,
                        'is_driver' => false,
                    ],
                    passwordConfigKey: 'saas.client_admin.password',
                    envVar: 'CLIENT_ADMIN_PASSWORD',
                    label: 'Client Admin',
                );
                $clientAdmin->syncRoles(['Admin']);

                // Seed Default Driver Accounts for Jalil Traders
                $drivers = [
                    [
                        'name'     => 'Azmat Ullah',
                        'email'    => 'azmat@jaliltraders.com',
                        'phone'    => '03449878802',
                        'passwordConfigKey' => 'saas.drivers.azmat.password',
                        'envVar'   => 'DRIVER_AZMAT_PASSWORD',
                    ],
                    [
                        'name'     => 'Shahid',
                        'email'    => 'shahid@jaliltraders.com',
                        'phone'    => '03463294729',
                        'passwordConfigKey' => 'saas.drivers.shahid.password',
                        'envVar'   => 'DRIVER_SHAHID_PASSWORD',
                    ],
                ];

                foreach ($drivers as $driverData) {
                    $driver = $this->seedUser(
                        email: $driverData['email'],
                        attributes: [
                            'name'      => $driverData['name'],
                            'phone'     => $driverData['phone'],
                            'tenant_id' => $defaultTenant->id,
                            'branch_id' => $primaryBranch->id,
                            'is_active' => true,
                            'is_driver' => true,
                        ],
                        passwordConfigKey: $driverData['passwordConfigKey'],
                        envVar: $driverData['envVar'],
                        label: 'Driver ' . $driverData['name'],
                    );
                    $driver->syncRoles(['Driver']);
                }

                // Attach existing non-Super-Admin users without tenant_id to default tenant
                User::whereNull('tenant_id')
                    ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
                    ->update([
                        'tenant_id' => $defaultTenant->id,
                        'branch_id' => $primaryBranch->id,
                    ]);

                // Backfill existing operational records with default tenant & primary branch
                $tables = [
                    'warehouses', 'locations', 'units', 'categories', 'products',
                    'stocks', 'stock_assignments', 'stock_movements', 'vehicles',
                    'customers', 'sales', 'sale_returns', 'payments', 'suppliers',
                    'purchases', 'purchase_payments', 'expenses', 'activity_logs',
                    'backups', 'monthly_stock_reports', 'system_task_settings',
                ];

                foreach ($tables as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                        DB::table($table)
                            ->whereNull('tenant_id')
                            ->update([
                                'tenant_id' => $defaultTenant->id,
                                'branch_id' => $primaryBranch->id,
                            ]);
                    }
                }
            }
        });
    }

    /**
     * Create or update a bootstrap user without ever falling back to a
     * known password outside local/testing. See class docblock for the
     * re-run semantics.
     */
    private function seedUser(string $email, array $attributes, string $passwordConfigKey, string $envVar, string $label): User
    {
        $user  = User::firstOrNew(['email' => $email]);
        $isNew = !$user->exists;

        $user->fill($attributes);

        $envPassword = config($passwordConfigKey);
        $envPassword = is_string($envPassword) && trim($envPassword) !== '' ? trim($envPassword) : null;

        if ($isNew) {
            $user->password = $envPassword ?? $this->devPasswordOrFail($envVar, $label);
        } elseif ($envPassword !== null) {
            // Explicit rotation: env var set => apply it.
            $user->password = $envPassword;
        }
        // Existing account + no env password: password left untouched.

        $user->save();

        return $user;
    }

    private function devPasswordOrFail(string $envVar, string $label): string
    {
        if (app()->environment(['local', 'testing'])) {
            // DEV ONLY default so local setups and tests work out of the box.
            // Never used outside local/testing.
            return 'password';
        }

        throw new RuntimeException(
            "SaaSBootstrapSeeder: {$label} account ke liye {$envVar} .env mein set karna zaroori hai. "
            . 'Baghair env password ke production mein account nahi banaya jayega (known password ka risk).'
        );
    }
}
