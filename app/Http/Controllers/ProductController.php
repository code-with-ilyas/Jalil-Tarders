<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Conversion factor optional hai: factor likha to Cotton -> Pieces/Litre
     * convert hoga (biscuit/oil), factor khali ya 0 ho to koi conversion nahi,
     * cheez Cotton mein hi rahegi (base unit = wholesale unit).
     */
    private function normalizedUnits($request): array
    {
        $wholesale = trim((string) ($request->wholesale_unit ?? ''));
        $retail = trim((string) ($request->unit ?? ''));
        $factor = (float) ($request->unit_size ?? 0);
        // Sirf wholesale: Cotton hi base. Sirf retail: retail hi base.
        // Dono + factor: retail base. Dono, factor khali: Cotton base.
        if ($wholesale !== '' && $retail === '') {
            return [$wholesale, $wholesale, null];
        }
        if ($retail !== '' && $wholesale === '') {
            return [$retail, $retail, null];
        }
        if ($factor <= 0) {
            return [$wholesale, $wholesale, null];
        }
        return [$retail, $wholesale, $factor];
    }

    /**
     * Retail price kab save hogi: sirf retail ho, conversion factor ho,
     * ya Retail aur Wholesale dono Cotton hon (ek hi unit, conversion nahi).
     * Cotton wholesale + Pieces/Liters retail aur factor khali ho to purana
     * rule waisa hi hai — retail save nahi hogi.
     */
    private function retailApplies($request): bool
    {
        $retail = trim((string) ($request->unit ?? ''));
        $wholesale = trim((string) ($request->wholesale_unit ?? ''));

        return $retail !== ''
            && ($wholesale === ''
                || (float) ($request->unit_size ?? 0) > 0
                || Product::cleanUnitLabel($retail) === Product::cleanUnitLabel($wholesale));
    }

    private function productRules(bool $update = false): array
    {
        return [
            'name' => 'required|string|max:255',
            'unit' => 'nullable|string|max:50|required_without:wholesale_unit',
            'wholesale_unit' => 'nullable|string|max:50|required_without:unit',
            'unit_size' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|max:255',
            'cost_price' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0|required_with:wholesale_unit',
        ];
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $products = Product::with(['prices', 'stocks.location'])
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('sku', 'LIKE', "%{$search}%")->orWhere('category', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();
        return view('products.index', compact('products'));
    }

    public function create()
    {
        $units = Unit::forProductDropdown();
        $categories = Category::forProductDropdown();
        return view('products.create', [
            'retailUnits'    => $units['retail'],
            'wholesaleUnits' => $units['wholesale'],
            'categories'     => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()?->tenant_id;

        $request->validate(array_merge(['sku' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('products', 'sku')->where('tenant_id', $tenantId)]], $this->productRules()));


        [$baseUnit, $wholesaleUnit, $unitSize] = $this->normalizedUnits($request);

        DB::transaction(function () use ($request, $baseUnit, $wholesaleUnit, $unitSize) {
            // 1. Product create karein
            $product = Product::create([
                'name' => $request->name,
                'sku' => $request->sku,
                'unit' => $baseUnit,
                'wholesale_unit' => $wholesaleUnit,
                'unit_size' => $unitSize,
                'category' => $request->category,
                'cost_price' => $request->cost_price,
                'is_active' => true,
            ]);

            // Dono alag units lekin factor khali: retail save nahi hogi.
            // Dono Cotton hon to retail price bhi save hogi.
            $retailApplies = $this->retailApplies($request);
            if ($retailApplies) {
                $product->prices()->create(['type' => 'retail', 'price' => $request->retail_price ?? 0]);
            }
            if (trim((string) $request->wholesale_unit) !== '') {
                $product->prices()->create(['type' => 'wholesale', 'price' => $request->wholesale_price ?? 0]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function show(Product $product)
    {
        $product->load(['prices', 'stocks.location']);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load('prices');
        $units = Unit::forProductDropdown();
        $categories = Category::forProductDropdown();
        return view('products.edit', [
            'product'        => $product,
            'retailUnits'    => $units['retail'],
            'wholesaleUnits' => $units['wholesale'],
            'categories'     => $categories,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $tenantId = auth()->user()?->tenant_id;

        $request->validate(array_merge(['sku' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($product->id)], 'is_active' => 'boolean'], $this->productRules(true)));


        [$baseUnit, $wholesaleUnit, $unitSize] = $this->normalizedUnits($request);

        DB::transaction(function () use ($request, $product, $baseUnit, $wholesaleUnit, $unitSize) {
            // 1. Product update karein
            $product->update([
                'name' => $request->name,
                'sku' => $request->sku,
                'unit' => $baseUnit,
                'wholesale_unit' => $wholesaleUnit,
                'unit_size' => $unitSize,
                'category' => $request->category,
                'cost_price' => $request->cost_price,
                'is_active' => $request->has('is_active'),
            ]);

            $retailApplies = $this->retailApplies($request);
            if ($retailApplies) {
                $product->prices()->updateOrCreate(['type' => 'retail'], ['price' => $request->retail_price ?? 0]);
            } else {
                $product->prices()->where('type', 'retail')->delete();
            }
            if (trim((string) $request->wholesale_unit) !== '') {
                $product->prices()->updateOrCreate(['type' => 'wholesale'], ['price' => $request->wholesale_price ?? 0]);
            } else {
                $product->prices()->where('type', 'wholesale')->delete();
            }
        });

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }
}