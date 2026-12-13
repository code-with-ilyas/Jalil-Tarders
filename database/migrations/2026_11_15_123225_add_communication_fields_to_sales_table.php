<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            // ============================================
            // 1. COMMUNICATION FIELDS
            // ============================================

            // Customer phone number at time of sale (WhatsApp)
            if (!Schema::hasColumn('sales', 'customer_phone')) {
                $table->string('customer_phone', 30)->nullable()->after('customer_id');
            }

            // Customer email at time of sale
            if (!Schema::hasColumn('sales', 'customer_email')) {
                $table->string('customer_email')->nullable()->after('customer_phone');
            }

            // WhatsApp send tracking
            if (!Schema::hasColumn('sales', 'whatsapp_number')) {
                $table->string('whatsapp_number', 30)->nullable()->after('customer_email');
            }

            if (!Schema::hasColumn('sales', 'whatsapp_sent_at')) {
                $table->timestamp('whatsapp_sent_at')->nullable()->after('whatsapp_number');
            }

            // Email send tracking
            if (!Schema::hasColumn('sales', 'email_sent_at')) {
                $table->timestamp('email_sent_at')->nullable()->after('whatsapp_sent_at');
            }

            // ============================================
            // 2. FINANCIAL AUDIT FIELDS
            // ============================================

            // Original total before discount (audit trail)
            if (!Schema::hasColumn('sales', 'sub_total')) {
                $table->decimal('sub_total', 15, 2)->default(0)->after('total_amount');
            }

            // Discount amount
            if (!Schema::hasColumn('sales', 'discount')) {
                $table->decimal('discount', 15, 2)->default(0)->after('sub_total');
            }

            // ============================================
            // 3. NOTES & SALE DATE
            // ============================================

            if (!Schema::hasColumn('sales', 'notes')) {
                $table->text('notes')->nullable()->after('due_amount');
            }

            if (!Schema::hasColumn('sales', 'sale_date')) {
                $table->date('sale_date')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $columns = [
                'customer_phone',
                'customer_email',
                'whatsapp_number',
                'whatsapp_sent_at',
                'email_sent_at',
                'sub_total',
                'discount',
                'notes',
                'sale_date',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('sales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};