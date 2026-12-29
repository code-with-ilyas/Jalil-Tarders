<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $customers = Customer::when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', "%{$search}%")->orWhere('phone', 'LIKE', "%{$search}%")->orWhere('email', 'LIKE', "%{$search}%")->orWhere('area', 'LIKE', "%{$search}%")))
            ->latest()->paginate(100)->withQueryString();
        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'type'  => 'required|in:retail,wholesale,shop',
            'phone' => 'nullable|string|max:20',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->where('tenant_id', $tenantId)],
            'address' => 'nullable|string',
            'area'  => 'nullable|string|max:255',
        ]);

        $customer = Customer::create([
            'name'      => $validated['name'],
            'type'      => $validated['type'],
            'phone'     => $validated['phone'] ?? null,
            'email'     => $validated['email'] ?? null,
            'address'   => $validated['address'] ?? null,
            'area'      => $validated['area'] ?? null,
            'is_active' => true,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'customer' => $customer]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer created successfully!');
    }

    public function show(Customer $customer)
    {
        $sales = $customer->sales()->latest()->paginate(5, ['*'], 'sales_page');
        $payments = $customer->payments()->latest()->paginate(5, ['*'], 'payments_page');

        $totalBilled = (float) $customer->sales()->sum('total_amount');
        $totalPaid = (float) $customer->payments()->sum('amount');

        return view('customers.show', compact('customer', 'sales', 'payments', 'totalBilled', 'totalPaid'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'type'  => 'required|in:retail,wholesale,shop',
            'phone' => 'nullable|string|max:20',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where('tenant_id', $tenantId)->ignore($customer->id),
            ],
            'address' => 'nullable|string',
            'area'  => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $customer->update([
            'name'      => $validated['name'],
            'type'      => $validated['type'],
            'phone'     => $validated['phone'] ?? null,
            'email'     => $validated['email'] ?? null,
            'address'   => $validated['address'] ?? null,
            'area'      => $validated['area'] ?? null,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully!');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully!');
    }

    // Ledger Detail (paginated — 5 per page for sales & payments, independent page params)
    public function ledger(Customer $customer)
    {
        $sales    = $customer->sales()->latest()->paginate(5, ['*'], 'sales_page');
        $payments = $customer->payments()->latest()->paginate(5, ['*'], 'payments_page');

        $totalBilled = $customer->sales()->sum('total_amount');
        $totalPaid   = $customer->sales()->sum('paid_amount');
        $totalDue    = $customer->sales()->sum('due_amount');

        return view('customers.ledger', compact(
            'customer', 'sales', 'payments', 'totalBilled', 'totalPaid', 'totalDue'
        ));
    }

    // Ledger Index — Split Due & Cleared Customers
    public function ledgerIndex(Request $request)
    {
        $filter = $request->get('filter', 'both');
        $search = trim((string) $request->get('search', ''));

        $applySearch = function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            }
        };

        $dueQuery = Customer::with(['sales', 'payments'])
            ->whereHas('sales', fn ($q) => $q->where('due_amount', '>', 0));
        $applySearch($dueQuery);

        $clearedQuery = Customer::with(['sales', 'payments'])
            ->has('sales')
            ->whereDoesntHave('sales', fn ($q) => $q->where('due_amount', '>', 0));
        $applySearch($clearedQuery);

        $queryParams = $request->except('ajax');
        $dueCustomers = $dueQuery->latest()->paginate(100, ['*'], 'due_page')->appends($queryParams);
        $clearedCustomers = $clearedQuery->latest()->paginate(100, ['*'], 'cleared_page')->appends($queryParams);

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('customers.partials.ledger_results', compact(
                    'dueCustomers', 'clearedCustomers', 'filter', 'search'
                ))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        return view('customers.ledger_index', compact(
            'dueCustomers', 'clearedCustomers', 'filter', 'search'
        ));
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'type'  => 'required|in:retail,wholesale',
        ]);

        $customer = Customer::create([
            'name'      => $validated['name'],
            'phone'     => $validated['phone'] ?? null,
            'type'      => $validated['type'],
            'is_active' => true,
        ]);

        return response()->json([
            'success'  => true,
            'customer' => [
                'id'    => $customer->id,
                'name'  => $customer->name,
                'phone' => $customer->phone,
                'type'  => $customer->type,
            ],
        ]);
    }
}