<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SaaSBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Seed Default Super Admin account
            $superAdmin = User::updateOrCreate(
                ['email' => 'net3ilyas@gmail.com'],
                [
                    'name'      => 'Super Admin',
                    'password'  => Hash::make('Faizan123@!'),
                    'tenant_id' => null,
                    'branch_id' => null,
                    'is_active' => true,
                    'is_driver' => false,
                ]
            );
            $superAdmin->syncRoles(['Super Admin']);

            // 2. Seed Global Default Site Settings (tenant_id = null) if empty
            if (Schema::hasTable('site_settings') && SiteSetting::whereNull('tenant_id')->count() === 0) {
                SiteSetting::setForTenant(null, SiteSetting::DEFAULT_SETTINGS);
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
                $clientAdmin = User::updateOrCreate(
                    ['email' => 'admin@jaliltraders.com'],
                    [
                        'name'      => 'Jalil Traders Admin',
                        'password'  => Hash::make('jalil123'),
                        'tenant_id' => $defaultTenant->id,
                        'branch_id' => $primaryBranch->id,
                        'is_active' => true,
                        'is_driver' => false,
                    ]
                );
                $clientAdmin->syncRoles(['Admin']);

                // Seed Default Driver Accounts for Jalil Traders
                $drivers = [
                    [
                        'name'     => 'Azmat Ullah',
                        'email'    => 'azmat@jaliltraders.com',
                        'phone'    => '03449878802',
                        'password' => 'Azmat@1234',
                    ],
                    [
                        'name'     => 'Shahid',
                        'email'    => 'shahid@jaliltraders.com',
                        'phone'    => '03463294729',
                        'password' => 'Shahid@1234',
                    ],
                ];

                foreach ($drivers as $driverData) {
                    $driver = User::updateOrCreate(
                        ['email' => $driverData['email']],
                        [
                            'name'      => $driverData['name'],
                            'phone'     => $driverData['phone'],
                            'password'  => Hash::make($driverData['password']),
                            'tenant_id' => $defaultTenant->id,
                            'branch_id' => $primaryBranch->id,
                            'is_active' => true,
                            'is_driver' => true,
                        ]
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
}
