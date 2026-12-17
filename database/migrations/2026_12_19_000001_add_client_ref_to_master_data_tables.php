<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 3 — master data offline.
     *
     * Master-data tables par client_ref (offline dedupe ke liye):
     * products, categories, units, warehouses, locations, vehicles.
     * Users par bhi client_ref + must_change_password: offline bana user
     * server-generated temporary password ke sath banta hai aur pehle
     * login par password badalna lazmi hota hai (plaintext password
     * kabhi device par queue nahi hota).
     */
    public function up(): void
    {
        foreach (['products', 'categories', 'units', 'warehouses', 'locations', 'vehicles'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->string('client_ref', 100)->nullable();
                $t->unique(['tenant_id', 'client_ref'], $table . '_tenant_client_ref_unique');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('client_ref', 100)->nullable();
            $table->unique('client_ref', 'users_client_ref_unique');
            $table->boolean('must_change_password')->default(false);
        });
    }

    public function down(): void
    {
        foreach (['products', 'categories', 'units', 'warehouses', 'locations', 'vehicles'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropUnique($table . '_tenant_client_ref_unique');
                $t->dropColumn('client_ref');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_client_ref_unique');
            $table->dropColumn(['client_ref', 'must_change_password']);
        });
    }
};
