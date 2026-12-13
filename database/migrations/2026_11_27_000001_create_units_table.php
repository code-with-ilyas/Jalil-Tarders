<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->enum('applies_to', ['retail', 'wholesale', 'both'])->default('both');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('units')->insert([
            ['name' => 'Liters (L)',      'code' => 'liter',      'applies_to' => 'retail',    'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kilogram (kg)',   'code' => 'kg',         'applies_to' => 'retail',    'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pieces (pcs)',    'code' => 'pcs',        'applies_to' => 'retail',    'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cotton (KG)',     'code' => 'cotton_kg',  'applies_to' => 'wholesale', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cotton (Bag)',    'code' => 'cotton_bag', 'applies_to' => 'wholesale', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cotton (Box)',    'code' => 'cotton_box', 'applies_to' => 'wholesale', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
