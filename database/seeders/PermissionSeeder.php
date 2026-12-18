<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'view dashboard',
            'view sales',
            'view sale returns',
            'view customers',
            'view shops',
            'view baqaya',
            'view purchases',
            'view purchase returns',
            'view expenses',
            'view products',
            'view warehouses',
            'view stock',
            'view assign-stock',
            'view vehicles',
            'view reports',
            'view profit reports',
            'view drivers',
            'view users',
            'view roles',
            'view backups',
            'create backups',
            'restore backups',
            'delete backups',
            'view shop orders',
            'create shop orders',
            'edit shop orders',
            'delete shop orders',
            'manage branches',
            'manage tenants',
            'manage site settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ── Super Admin: platform owner permissions ──
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $superAdmin->syncPermissions(Permission::all());

        // ── Admin: client admin permissions ──
        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $admin->syncPermissions(
            Permission::whereNotIn('name', ['manage tenants', 'manage site settings'])->get()
        );

        // ── Warehouse Manager ──
        $manager = Role::firstOrCreate(['name' => 'Warehouse Manager']);
        $manager->syncPermissions([
            'view dashboard',
            'view products',
            'view warehouses',
            'view stock',
            'view assign-stock',
            'view vehicles',
            'view reports',
            'view profit reports',
        ]);

        // ── Driver (uses Driver Portal + own returns/payments) ──
        $driver = Role::firstOrCreate(['name' => 'Driver']);
        $driver->syncPermissions([
            'view dashboard',
            'view assign-stock',
            'view vehicles',
            'view baqaya',
            'view sale returns',
        ]);

        // ── Shopkeeper ──
        $shopkeeper = Role::firstOrCreate(['name' => 'Shopkeeper']);
        $shopkeeper->syncPermissions([
            'view dashboard',
            'view customers',
            'view shops',
            'view sales',
            'view baqaya',
            'view sale returns',
            'view purchases',
            'view purchase returns',
            'view reports',
            'view profit reports',
        ]);

        // ── Cashier (POS, Cash/Baqaya Recoveries, Returns, Expenses & Daily Report) ──
        $cashier = Role::firstOrCreate(['name' => 'Cashier']);
        $cashier->syncPermissions([
            'view dashboard',
            'view sales',
            'view baqaya',
            'view customers',
            'view sale returns',
            'view expenses',
            'view reports',
        ]);

        // ── Salesman (Sales, Customers, Baqaya, Returns, Stock/Product Lookup) ──
        $salesman = Role::firstOrCreate(['name' => 'Salesman']);
        $salesman->syncPermissions([
            'view dashboard',
            'view sales',
            'view customers',
            'view shops',
            'view baqaya',
            'view sale returns',
            'view products',
            'view stock',
            'view reports',
        ]);
    }
}
