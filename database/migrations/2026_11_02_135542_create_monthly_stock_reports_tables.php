<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ==================================================
        // HEADER — one row per month (unique on `month`)
        // ==================================================
        Schema::create('monthly_stock_reports', function (Blueprint $table) {
            $table->id();

            $table->string('report_no', 30)->unique();      // e.g. SR-2026-10
            $table->string('month', 7)->unique();           // e.g. 2026-10
            $table->string('status', 20)->default('finalized');

            $table->decimal('total_opening', 14, 2)->default(0);
            $table->decimal('total_in',      14, 2)->default(0);
            $table->decimal('total_out',     14, 2)->default(0);
            $table->decimal('total_closing', 14, 2)->default(0);
            $table->decimal('total_value',   14, 2)->default(0);

            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });

        // ==================================================
        // ITEMS — one row per product × location per report
        // ==================================================
        Schema::create('monthly_stock_report_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('monthly_stock_report_id')
                ->constrained('monthly_stock_reports')
                ->cascadeOnDelete();

            // Frozen location snapshot
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('location_name', 100);
            $table->string('location_type', 20);            // warehouse | shop | vehicle

            // Frozen product snapshot
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 150);
            $table->string('product_sku', 50)->nullable();
            $table->string('unit', 20)->nullable();
            $table->decimal('rate', 14, 2)->default(0);     // retail price at generation time

            // Numbers
            $table->decimal('opening', 14, 2)->default(0);
            $table->decimal('in_qty',  14, 2)->default(0);
            $table->decimal('out_qty', 14, 2)->default(0);
            $table->decimal('closing', 14, 2)->default(0);
            $table->decimal('value',   14, 2)->default(0);

            $table->timestamps();

            $table->index(['monthly_stock_report_id', 'location_type'], 'msr_items_report_loc_type_idx');
            $table->index(['monthly_stock_report_id', 'location_id'], 'msr_items_report_loc_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_stock_report_items');
        Schema::dropIfExists('monthly_stock_reports');
    }
};