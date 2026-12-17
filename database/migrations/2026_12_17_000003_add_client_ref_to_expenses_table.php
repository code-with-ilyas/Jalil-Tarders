<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Main-system Offline Phase 1 — offline expense ki idempotency key.
     * (tenant_id, client_ref) unique: dobara sync par duplicate expense
     * nahi banta. Online expenses ke liye client_ref null rehta hai.
     *
     * Sath mein created_by column bhi add hota hai: Expense model ka
     * creator() relation aur fillable pehle se created_by expect karte
     * thay lekin table mein column kabhi bana hi nahi tha — offline
     * sync ko expense banane wale user ka record chahiye.
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'client_ref')) {
                $table->string('client_ref', 100)->nullable();
            }
            if (!Schema::hasColumn('expenses', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->unique(['tenant_id', 'client_ref'], 'expenses_tenant_client_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique('expenses_tenant_client_ref_unique');
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('expenses', 'client_ref')) {
                $table->dropColumn('client_ref');
            }
        });
    }
};
