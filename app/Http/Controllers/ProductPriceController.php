<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Http\Request;

class ProductPriceController extends Controller
{
    public function index()
    {
        // Saare products unki prices ke sath load karein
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
        $request->validate([
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
        ]);

        // Retail Price update ya create karein
        $product->prices()->updateOrCreate(
            ['type' => 'retail'],
            ['price' => $request->retail_price]
        );

        // Wholesale Price update ya create karein
        $product->prices()->updateOrCreate(
            ['type' => 'wholesale'],
            ['price' => $request->wholesale_price]
        );

        return redirect()->route('prices.index')->with('success', 'Product prices updated successfully!');
    }
}