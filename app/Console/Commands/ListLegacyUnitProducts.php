<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

/**
 * Purane unit walay products ki sirf list — kuch delete ya change nahi hota.
 * Admin/user list dekh kar product Edit se Cotton/Liters/Pieces set karega.
 */
class ListLegacyUnitProducts extends Command
{
    protected $signature = 'units:old-data-list';

    protected $description = 'Purane kg/bag/carton unit walay products ki list (delete kuch nahi hoga)';

    public function handle(): int
    {
        $products = Product::withoutGlobalScopes()->with('stocks')->orderBy('name')->get()
            ->filter(fn (Product $p) => $p->hasLegacyUnit());

        if ($products->isEmpty()) {
            $this->info('Koi purana unit wala product nahi mila. Sab Cotton/Liters/Pieces hain.');

            return self::SUCCESS;
        }

        $this->warn('Ye products purane unit par hain. Delete kuch nahi hoga — Edit karke Cotton/Liters/Pieces aur conversion factor set karein:');
        $this->table(
            ['ID', 'Product', 'Purana Retail Unit', 'Purana Wholesale Unit', 'Factor', 'Stock', 'Ab Screen Par'],
            $products->map(fn (Product $p) => [
                $p->id,
                $p->name,
                $p->unit ?: '-',
                $p->wholesale_unit ?: '-',
                $p->unit_size ?: '-',
                rtrim(rtrim(number_format((float) $p->stocks->sum('quantity'), 2), '0'), '.'),
                $p->formatBaseQuantity((float) $p->stocks->sum('quantity')),
            ])->all()
        );

        return self::SUCCESS;
    }
}
