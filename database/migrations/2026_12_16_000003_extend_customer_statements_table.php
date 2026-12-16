<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_statements', function (Blueprint $table) {
            // Tenant isolation — pehle ye column nahi tha
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable();

            // Statement period + snapshot totals
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('total_sales', 12, 2)->default(0);
            $table->decimal('total_payments', 12, 2)->default(0);
            $table->decimal('total_returns', 12, 2)->default(0);
            $table->decimal('closing_balance', 12, 2)->default(0);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();

            // Purani image-based statements ke liye tha; generated statements mein image nahi hoti
            $table->string('image_path')->nullable()->change();
        });

        // Mojooda rows ka tenant customer se backfill karein
        DB::statement('UPDATE customer_statements SET tenant_id = (SELECT tenant_id FROM customers WHERE customers.id = customer_statements.customer_id) WHERE tenant_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('customer_statements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropConstrainedForeignId('generated_by');
            $table->dropColumn([
                'branch_id',
                'period_from',
                'period_to',
                'opening_balance',
                'total_sales',
                'total_payments',
                'total_returns',
                'closing_balance',
            ]);
            $table->string('image_path')->nullable(false)->change();
        });
    }
};
