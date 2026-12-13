<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Free-text name (for helpers / non-user receivers)
            $table->string('received_by_name', 100)
                ->nullable()
                ->after('payment_method');

            // Optional link to a real system user (admin / shopkeeper / driver)
            $table->foreignId('received_by_user_id')
                ->nullable()
                ->after('received_by_name')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['received_by_user_id']);
            $table->dropColumn(['received_by_user_id', 'received_by_name']);
        });
    }
};