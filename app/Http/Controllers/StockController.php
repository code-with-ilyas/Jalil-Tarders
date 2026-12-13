<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        // Saari active locations load karein
        $locationsQuery = Location::where('is_active', true)->orderBy('type')->orderBy('name');

        if ($request->filled('location_id')) {
            $locationsQuery->where('id', $request->location_id);
        }

        $locations = $locationsQuery->get();

        // Filters
        $productFilter = $request->filled('product_id') ? $request->product_id : null;
        $search = $request->filled('search') ? $request->search : null;
        $showZero = $request->get('show_zero') === '1';

        // Har location ke items load karein
        $groupedStocks = $locations->map(function($location) use ($productFilter, $search, $showZero) {
            $query = Stock::with('product')
                ->where('location_id', $location->id);

            if ($productFilter) {
                $query->where('product_id', $productFilter);
            }

            if (!$showZero) {
                $query->where('quantity', '>', 0);
            }

            if ($search) {
                $query->whereHas('product', function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('sku', 'LIKE', "%{$search}%");
                });
            }

            $items = $query->join('products', 'stocks.product_id', '=', 'products.id')
                ->orderBy('products.name')
                ->select('stocks.*')
                ->get();

            return [
                'location' => $location,
                'items' => $items,
                'items_count' => $items->count(),
                'total_quantity' => $items->sum('quantity'),
                'total_value' => $items->sum(fn($s) => $s->quantity * ($s->product->retailPrice() ?? 0)),
            ];
        });

        // Agar search ya product filter hai, toh sirf wo locations dikhayein jahan matching items hon
        if ($search || $productFilter) {
            $groupedStocks = $groupedStocks->filter(fn($g) => $g['items_count'] > 0);
        }

        // Pagination
        $page = $request->get('page', 1);
        $perPage = 10;
        $total = $groupedStocks->count();
        $paginatedGroups = new \Illuminate\Pagination\LengthAwarePaginator(
            $groupedStocks->forPage($page, $perPage)->values(),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // ============================================================
        // ⭐ AJAX REQUEST DETECTION — Live Search ke liye
        // ============================================================
        // Agar request AJAX hai (live search se aayi), toh sirf
        // partial return karein — full page layout nahi.
        // Yeh load time ko 10x fast banata hai.
        // ============================================================
        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('stocks.partials.grouped-list', ['groupedStocks' => $paginatedGroups])
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        // Normal page load — full view
        $allLocations = Location::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        // Summary stats
        $totalUnits = Stock::where('quantity', '>', 0)->sum('quantity');
        $totalValue = Stock::with('product')->where('quantity', '>', 0)->get()
            ->sum(fn($s) => $s->quantity * ($s->product->retailPrice() ?? 0));
        $locationsWithStock = Stock::where('quantity', '>', 0)->distinct('location_id')->count('location_id');

        return view('stocks.index', [
            'groupedStocks' => $paginatedGroups,
            'locations' => $allLocations,
            'products' => $products,
            'totalUnits' => $totalUnits,
            'totalValue' => $totalValue,
            'totalLocations' => $locationsWithStock,
        ]);
    }

    public function create()
    {
        $locations = Location::where('is_active', true)->get();
        $products = Product::where('is_active', true)->with('stocks')->get();
        return view('stocks.create', compact('locations', 'products'));
    }

    public function edit(Stock $stock)
    {
        $locations = Location::where('is_active', true)->get();
        $products = Product::where('is_active', true)->get();
        return view('stocks.edit', compact('stock', 'locations', 'products'));
    }

    public function update(Request $request, Stock $stock)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $stock) {
            $oldQuantity = $stock->quantity;
            $newQuantity = $request->quantity;
            $difference = $newQuantity - $oldQuantity;

            $stock->update(['quantity' => $newQuantity]);

            StockMovement::create([
                'to_location_id' => $stock->location_id,
                'product_id' => $stock->product_id,
                'quantity' => abs($difference),
                'type' => 'adjustment',
                'created_by' => auth()->id(),
                'notes' => $request->notes ?? 'Manual adjustment from ' . $oldQuantity . ' to ' . $newQuantity,
            ]);
        });

        return redirect()->route('stocks.index')->with('success', 'Stock updated successfully!');
    }

    public function store(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.01',
            'type' => 'required|in:manual_in,manual_out',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request) {
            $stock = Stock::firstOrCreate(
                ['location_id' => $request->location_id, 'product_id' => $request->product_id],
                ['quantity' => 0]
            );

            if ($request->type === 'manual_in') {
                $stock->increment('quantity', $request->quantity);
            } else {
                if ($stock->quantity < $request->quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantity' => 'Not enough stock available. Current: ' . $stock->quantity,
                    ]);
                }
                $stock->decrement('quantity', $request->quantity);
            }

            StockMovement::create([
                'from_location_id' => $request->type === 'manual_out' ? $request->location_id : null,
                'to_location_id' => $request->type === 'manual_in' ? $request->location_id : null,
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'type' => $request->type,
                'created_by' => auth()->id(),
                'notes' => $request->notes,
            ]);
        });

        return redirect()->route('stocks.index')->with('success', 'Stock adjusted successfully!');
    }
}