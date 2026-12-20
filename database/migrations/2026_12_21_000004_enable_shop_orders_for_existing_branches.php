<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Shop Orders module ko purani branches ke liye bhi ON karein.
 *
 * Masla: migration 2026_12_21_000003 ne sirf tenants ki enabled_modules
 * list theek ki thi. Lekin asal shops mein primary Branch ke paas bhi
 * wahi purani explicit list hoti hai (TenantController branch ko tenant
 * wali hi list deta hai) aur owner user ka branch_id set hota hai.
 * Is liye Branch::hasModule('shop_orders') phir bhi false ata tha —
 * sidebar mein Shop Orders ka link nazar nahi ata tha aur
 * station.access middleware board par 403 ("disabled for your branch")
 * de deta tha, halanke tenant ke liye module ON ho chuka tha.
 *
 * Hal: jin branches ki list khali nahi hai aur us mein 'shop_orders'
 * nahi hai, un ki list mein 'shop_orders' shamil kar dein.
 * Khali/null list walon ko haath nahi lagaya jata (un ke liye branch
 * tenant ki setting follow karti hai). Tenant ka module OFF ho to
 * branch list mein shamil hona akela module ON nahi karta —
 * Branch::hasModule pehle tenant ko check karta hai.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('branches')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->each(function ($branch) {
                $modules = json_decode($branch->enabled_modules, true);

                if (!is_array($modules) || empty($modules)) {
                    return;
                }

                if (in_array('shop_orders', $modules, true)) {
                    return;
                }

                $modules[] = 'shop_orders';

                DB::table('branches')
                    ->where('id', $branch->id)
                    ->update(['enabled_modules' => json_encode(array_values($modules))]);
            });
    }

    public function down(): void
    {
        DB::table('branches')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->each(function ($branch) {
                $modules = json_decode($branch->enabled_modules, true);

                if (!is_array($modules) || !in_array('shop_orders', $modules, true)) {
                    return;
                }

                $modules = array_values(array_diff($modules, ['shop_orders']));

                DB::table('branches')
                    ->where('id', $branch->id)
                    ->update(['enabled_modules' => json_encode($modules)]);
            });
    }
};
