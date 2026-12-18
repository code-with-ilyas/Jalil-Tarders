<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Shop Orders module ko purani shops (tenants) ke liye ON karein.
 *
 * Masla: jin tenants ki enabled_modules list pehle se set hai (khali nahi),
 * un ke liye Tenant::hasModule('shop_orders') false ata tha kyunke
 * 'shop_orders' us purani list mein maujood nahi tha — is liye sidebar
 * mein Shop Orders ka link hi nazar nahi ata tha aur routes bhi band thay.
 *
 * Hal: jin tenants ki list khali nahi hai aur us mein 'shop_orders'
 * nahi hai, un ki list mein 'shop_orders' shamil kar dein.
 * Khali/null list walon ko haath nahi lagaya jata (un ke liye module
 * pehle se ON samjha jata hai).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenants')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->each(function ($tenant) {
                $modules = json_decode($tenant->enabled_modules, true);

                if (!is_array($modules) || empty($modules)) {
                    return;
                }

                if (in_array('shop_orders', $modules, true)) {
                    return;
                }

                $modules[] = 'shop_orders';

                DB::table('tenants')
                    ->where('id', $tenant->id)
                    ->update(['enabled_modules' => json_encode(array_values($modules))]);
            });
    }

    public function down(): void
    {
        DB::table('tenants')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->each(function ($tenant) {
                $modules = json_decode($tenant->enabled_modules, true);

                if (!is_array($modules) || !in_array('shop_orders', $modules, true)) {
                    return;
                }

                $modules = array_values(array_diff($modules, ['shop_orders']));

                DB::table('tenants')
                    ->where('id', $tenant->id)
                    ->update(['enabled_modules' => json_encode($modules)]);
            });
    }
};
