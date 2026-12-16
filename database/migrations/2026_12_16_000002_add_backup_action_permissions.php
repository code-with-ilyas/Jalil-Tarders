<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Backups ki permissions alag karein: sirf 'view backups' wale user
     * backup bana/restore/delete/download nahi kar sakenge.
     * Nayi permissions sirf Super Admin aur Admin roles ko milti hain.
     */
    public function up(): void
    {
        $permissions = ['create backups', 'restore backups', 'delete backups'];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        foreach (['Super Admin', 'Admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', ['create backups', 'restore backups', 'delete backups'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
