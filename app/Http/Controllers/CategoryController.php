<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        if (!Schema::hasTable('categories')) {
            $categories = new LengthAwarePaginator([], 0, 15);
            return view('categories.index', [
                'categories'       => $categories,
                'totalCategories'  => 0,
                'activeCount'      => 0,
                'inactiveCount'    => 0,
                'categorizedCount' => 0,
                'productCounts'    => collect(),
                'needsMigration'   => true,
                'statusFilter'     => 'all',
                'search'           => '',
            ]);
        }

        Category::ensureDefaultsExist();

        $search       = trim((string) $request->get('search', ''));
        $statusFilter = $request->get('status', 'all');

        $query = Category::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('slug', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $categories = $query->orderBy('name')
            ->paginate(100)
            ->appends($request->except('ajax'));

        $productCounts = Product::whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('categories.partials.table', compact('categories', 'productCounts'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        $totalCategories  = Category::count();
        $activeCount      = Category::where('is_active', true)->count();
        $inactiveCount    = Category::where('is_active', false)->count();
        $categorizedCount = Product::whereNotNull('category')->where('category', '!=', '')->count();

        return view('categories.index', [
            'categories'       => $categories,
            'totalCategories'  => $totalCategories,
            'activeCount'      => $activeCount,
            'inactiveCount'    => $inactiveCount,
            'categorizedCount' => $categorizedCount,
            'productCounts'    => $productCounts,
            'needsMigration'   => false,
            'statusFilter'     => $statusFilter,
            'search'           => $search,
        ]);
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('categories')) {
            return redirect()->route('categories.index')
                ->with('error', 'Categories table not found. Please run database migrations first (php artisan migrate).');
        }

        $slug = $request->filled('slug')
            ? Str::slug((string) $request->input('slug'))
            : Str::slug((string) $request->input('name'));

        $request->merge(['slug' => $slug ?: ('cat-' . uniqid())]);

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->where('tenant_id', $tenantId)],
            'slug'        => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->where('tenant_id', $tenantId)],
            'description' => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        Category::create([
            'name'        => trim($validated['name']),
            'slug'        => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return redirect()->route('categories.index')->with('success', 'Category added successfully!');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $slug = $request->filled('slug')
            ? Str::slug((string) $request->input('slug'))
            : Str::slug((string) $request->input('name'));

        $request->merge(['slug' => $slug ?: $category->slug]);

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->where('tenant_id', $tenantId)->ignore($category->id)],
            'slug'        => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->where('tenant_id', $tenantId)->ignore($category->id)],
            'description' => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        $oldName = $category->name;
        $newName = trim($validated['name']);

        DB::transaction(function () use ($request, $category, $validated, $oldName, $newName) {
            $category->update([
                'name'        => $newName,
                'slug'        => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'is_active'   => $request->has('is_active'),
            ]);

            if ($oldName !== $newName) {
                Product::where('category', $oldName)->update(['category' => $newName]);
            }
        });

        return redirect()->route('categories.index')->with('success', 'Category updated successfully!');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted successfully!');
    }
}
