<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $existing = Schema::hasTable('products')
            ? DB::table('products')->whereNotNull('category')->where('category', '!=', '')->distinct()->pluck('category')
            : collect();

        $seeds = $existing->isNotEmpty()
            ? $existing
            : collect(['Beverages', 'Grocery & Staples', 'Dairy & Bakery', 'Oil & Ghee', 'Snacks & Confectionery']);

        $usedSlugs = [];
        foreach ($seeds as $name) {
            $cleanName = trim((string) $name);
            if ($cleanName === '') continue;

            $slug = Str::slug($cleanName) ?: 'cat';
            $base = $slug;
            $i = 1;
            while (in_array($slug, $usedSlugs, true)) {
                $slug = $base . '-' . (++$i);
            }
            $usedSlugs[] = $slug;

            DB::table('categories')->insertOrIgnore([
                'name'       => $cleanName,
                'slug'       => $slug,
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
