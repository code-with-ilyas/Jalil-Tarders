<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tenantTables = [
        'warehouses',
        'locations',
        'units',
        'categories',
        'products',
        'stocks',
        'stock_assignments',
        'stock_movements',
        'vehicles',
        'customers',
        'sales',
        'sale_returns',
        'payments',
        'suppliers',
        'purchases',
        'purchase_payments',
        'expenses',
        'activity_logs',
        'backups',
        'monthly_stock_reports',
        'system_task_settings',
    ];

    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'tenant_id')) {
                    $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                }
                if (!Schema::hasColumn('users', 'branch_id')) {
                    $table->foreignId('branch_id')->nullable()->after('tenant_id')->constrained('branches')->nullOnDelete();
                }
                if (!Schema::hasColumn('users', 'profile_photo')) {
                    $table->string('profile_photo')->nullable()->after('email');
                }
            });
        }

        foreach ($this->tenantTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->cascadeOnDelete();
                }
                if (!Schema::hasColumn($tableName, 'branch_id')) {
                    $table->foreignId('branch_id')->nullable()->after('tenant_id')->constrained('branches')->nullOnDelete();
                }
            });
        }

        // Convert global unique constraints into per-tenant composite unique constraints
        $perTenantUniques = [
            'units'                => ['code'],
            'categories'           => ['name', 'slug'],
            'products'             => ['sku'],
            'vehicles'             => ['plate_number'],
            'customers'            => ['email'],
            'system_task_settings' => ['command'],
            'monthly_stock_reports'=> ['month'],
        ];

        foreach ($perTenantUniques as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $col) {
                $oldIndex = "{$table}_{$col}_unique";
                $newIndex = "{$table}_tenant_{$col}_unique";
                try {
                    Schema::table($table, function (Blueprint $t) use ($oldIndex, $col, $newIndex) {
                        $t->dropUnique($oldIndex);
                        $t->unique(['tenant_id', $col], $newIndex);
                    });
                } catch (\Throwable $e) {
                    // Index may already be updated or absent
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tenantTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'branch_id')) {
                    $table->dropConstrainedForeignId('branch_id');
                }
                if (Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->dropConstrainedForeignId('tenant_id');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'profile_photo')) {
                    $table->dropColumn('profile_photo');
                }
                if (Schema::hasColumn('users', 'branch_id')) {
                    $table->dropConstrainedForeignId('branch_id');
                }
                if (Schema::hasColumn('users', 'tenant_id')) {
                    $table->dropConstrainedForeignId('tenant_id');
                }
            });
        }
    }
};
