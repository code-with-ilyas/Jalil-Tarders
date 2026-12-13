<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('image_path'); // Image kahan save hui hai
            $table->decimal('due_amount', 12, 2)->default(0); // Us waqt kitna baqaya tha
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_statements');
    }
};