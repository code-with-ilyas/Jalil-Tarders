<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Shop Orders ki permissions: view / create / edit / delete.
     * Roles tenant-scoped hain, is liye 'Admin' aur 'Super Admin' naam ke
     * tamam roles ko milti hain (system + tenant Admin dono).
     */
    public function up(): void
    {
        $permissions = [
            'view shop orders',
            'create shop orders',
            'edit shop orders',
            'delete shop orders',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        Role::whereIn('name', ['Super Admin', 'Admin'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'view shop orders',
            'create shop orders',
            'edit shop orders',
            'delete shop orders',
        ])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
