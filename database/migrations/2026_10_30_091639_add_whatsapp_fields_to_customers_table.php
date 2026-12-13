<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable()->after('phone');
            $table->timestamp('last_whatsapp_sent_at')->nullable()->after('whatsapp_number');
            $table->decimal('baqaya_amount', 10, 2)->nullable()->after('last_whatsapp_sent_at');
        });

        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->text('message')->nullable();
            $table->string('status', 20);
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'last_whatsapp_sent_at', 'baqaya_amount']);
        });
        Schema::dropIfExists('whatsapp_logs');
    }
};