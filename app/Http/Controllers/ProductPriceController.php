<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductPriceController extends Controller
{
    public function index()
    {
        $products = Product::with('prices')->latest()->paginate(100);
        return view('prices.index', compact('products'));
    }

    public function edit(Product $product)
    {
        $product->load('prices');
        return view('prices.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $product->load('prices');
        $request->validate([
            'retail_price' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
        ]);

        // Jo side set hai sirf wohi update hogi, dusri side save nahi hogi
        if ($product->hasRetail() && $request->filled('retail_price')) {
            $product->prices()->updateOrCreate(['type' => 'retail'], ['price' => $request->retail_price]);
        }
        if ($product->hasWholesale() && $request->filled('wholesale_price')) {
            $product->prices()->updateOrCreate(['type' => 'wholesale'], ['price' => $request->wholesale_price]);
        }

        return redirect()->route('prices.index')->with('success', 'Product prices updated successfully!');
    }
}
