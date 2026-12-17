<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 1 — Admin Review list.
     *
     * Jab offline sale sync hoti hai aur kisi item ka stock kam par jaye
     * (available = quantity - reserved_quantity se zyada quantity bik gayi),
     * to sale record ho jati hai, stock 0 par floor ho jata hai (kabhi
     * negative nahi), aur shortfall yahan review ke liye aa jata hai.
     * Admin review ko stock adjustment se Resolve ya note ke sath
     * Dismiss kar sakta hai.
     */
    public function up(): void
    {
        Schema::create('offline_sync_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('requested_qty', 15, 2)->default(0);
            $table->decimal('available_qty', 15, 2)->default(0);
            $table->decimal('shortfall_qty', 15, 2)->default(0);
            $table->string('status')->default('pending'); // pending | resolved | dismissed
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index('sale_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sync_reviews');
    }
};
