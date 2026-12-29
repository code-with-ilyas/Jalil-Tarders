<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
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

        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('products', 'sku')->where('tenant_id', $tenantId)],
            'unit' => 'required|string|max:50',
            'wholesale_unit' => 'required|string|max:50',
            'unit_size' => 'nullable|numeric|min:0.01',
            'category' => 'nullable|string|max:255',
            'cost_price' => 'nullable|numeric|min:0',
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
        ]);

        // Wholesale unit retail se alag ho (carton vs pcs) to Unit Size lazmi hai:
        // 1 carton = kitne pcs/kg, warna conversion nahi hogi.
        if (mb_strtolower(trim((string) $request->wholesale_unit)) !== mb_strtolower(trim((string) $request->unit))
            && (float) ($request->unit_size ?? 0) <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'unit_size' => 'Unit Size lazmi hai — 1 ' . $request->wholesale_unit . ' mein kitni ' . $request->unit . ' quantity hai, woh likhein (masalan 12).',
            ]);
        }

        DB::transaction(function () use ($request) {
            // 1. Product create karein
            $product = Product::create([
                'name' => $request->name,
                'sku' => $request->sku,
                'unit' => $request->unit,
                'wholesale_unit' => $request->wholesale_unit,
                'unit_size' => $request->unit_size,
                'category' => $request->category,
                'cost_price' => $request->cost_price,
                'is_active' => true,
            ]);

            // 2. Retail Price save karein
            $product->prices()->create([
                'type' => 'retail',
                'price' => $request->retail_price,
            ]);

            // 3. Wholesale Price save karein
            $product->prices()->create([
                'type' => 'wholesale',
                'price' => $request->wholesale_price,
            ]);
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

        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($product->id)],
            'unit' => 'required|string|max:50',
            'wholesale_unit' => 'required|string|max:50',
            'unit_size' => 'nullable|numeric|min:0.01',
            'category' => 'nullable|string|max:255',
            'cost_price' => 'nullable|numeric|min:0',
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        if (mb_strtolower(trim((string) $request->wholesale_unit)) !== mb_strtolower(trim((string) $request->unit))
            && (float) ($request->unit_size ?? 0) <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'unit_size' => 'Unit Size lazmi hai — 1 ' . $request->wholesale_unit . ' mein kitni ' . $request->unit . ' quantity hai, woh likhein (masalan 12).',
            ]);
        }

        DB::transaction(function () use ($request, $product) {
            // 1. Product update karein
            $product->update([
                'name' => $request->name,
                'sku' => $request->sku,
                'unit' => $request->unit,
                'wholesale_unit' => $request->wholesale_unit,
                'unit_size' => $request->unit_size,
                'category' => $request->category,
                'cost_price' => $request->cost_price,
                'is_active' => $request->has('is_active'),
            ]);

            // 2. Retail Price update ya create karein
            $product->prices()->updateOrCreate(
                ['type' => 'retail'],
                ['price' => $request->retail_price]
            );

            // 3. Wholesale Price update ya create karein
            $product->prices()->updateOrCreate(
                ['type' => 'wholesale'],
                ['price' => $request->wholesale_price]
            );
        });

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }
}