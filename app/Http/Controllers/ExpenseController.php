<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $expenses = Expense::when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('title', 'LIKE', "%{$search}%")->orWhere('category', 'LIKE', "%{$search}%")->orWhere('reference', 'LIKE', "%{$search}%")->orWhere('notes', 'LIKE', "%{$search}%")))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(100)->withQueryString();

        $totalExpenses = Expense::sum('amount');

        $thisMonthExpenses = Expense::whereMonth(
            'expense_date', now()->month
        )->whereYear(
            'expense_date', now()->year
        )->sum('amount');

        $todayExpenses = Expense::whereDate(
            'expense_date', today()
        )->sum('amount');

        return view('expenses.index', compact(
            'expenses',
            'totalExpenses',
            'thisMonthExpenses',
            'todayExpenses'
        ));
    }

    public function create()
    {
        return view('expenses.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank,card,online',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ]);

        Expense::create($validated);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense added successfully!');
    }

    public function show(Expense $expense)
    {
        $expense->load('creator');

        return view('expenses.show', compact('expense'));
    }

    public function edit(Expense $expense)
    {
        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank,card,online',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ]);

        $expense->update($validated);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense updated successfully!');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense deleted successfully!');
    }
}
