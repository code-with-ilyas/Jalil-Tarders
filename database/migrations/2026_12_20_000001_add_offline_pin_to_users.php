<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Main Offline Phase 4 — device PIN lock ke liye users par PIN verifier.
 *
 * PIN kabhi plaintext save nahi hota: sirf per-user salt + SHA-256
 * verifier (sha256(salt . ':' . pin)) save hota hai. Yehi verifier
 * bootstrap snapshot mein device ko jata hai taake PIN offline bhi
 * check ho sake. Yeh ek casual device lock hai (4-digit PIN), data
 * encryption nahi — asal hifazat login session ki hai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('offline_pin_salt', 32)->nullable()->after('must_change_password');
            $table->string('offline_pin_hash', 64)->nullable()->after('offline_pin_salt');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['offline_pin_salt', 'offline_pin_hash']);
        });
    }
};
