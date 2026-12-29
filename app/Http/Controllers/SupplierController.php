<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount('purchases');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                  ->orWhere('company_name', 'LIKE', "%{$s}%")
                  ->orWhere('phone', 'LIKE', "%{$s}%")
                  ->orWhere('email', 'LIKE', "%{$s}%");
            });
        }

        $suppliers = $query->latest()->paginate(100)->withQueryString();

        // AJAX partial for live search
        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('suppliers.partials.table', compact('suppliers'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        // Summary stats
        $totalSuppliers = Supplier::count();
        $totalPayable   = (float) \App\Models\Purchase::sum('due_amount');

        return view('suppliers.index', compact('suppliers', 'totalSuppliers', 'totalPayable'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone'        => 'nullable|string|max:30',
            'email'        => 'nullable|email|max:255',
            'address'      => 'nullable|string',
            'notes'        => 'nullable|string',
            'is_active'    => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        Supplier::create($data);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier add ho gaya!');
    }

    public function show(Supplier $supplier)
    {
        $purchases = $supplier->purchases()
            ->latest()
            ->withCount('payments')
            ->paginate(10, ['*'], 'purchases_page')
            ->withQueryString();

        $payments = $supplier->payments()
            ->with('purchase')
            ->latest()
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString();

        return view('suppliers.show', compact('supplier', 'purchases', 'payments'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone'        => 'nullable|string|max:30',
            'email'        => 'nullable|email|max:255',
            'address'      => 'nullable|string',
            'notes'        => 'nullable|string',
            'is_active'    => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $supplier->update($data);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier update ho gaya!');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchases()->count() > 0) {
            return back()->with('error', 'Supplier delete nahi ho sakta — is ke purchases record hain. Pehle purchases delete karein.');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier delete ho gaya!');
    }
}