<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Purchase Returns ke liye alag permission. Jin roles ke paas
     * 'view purchases' hai unhein ye bhi mil jati hai (Admin/Super Admin
     * lazmi shamil hain).
     */
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'view purchase returns', 'guard_name' => 'web']);

        $roles = Role::whereHas('permissions', fn ($q) => $q->where('name', 'view purchases'))
            ->orWhereIn('name', ['Super Admin', 'Admin'])
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo('view purchase returns');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'view purchase returns')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
