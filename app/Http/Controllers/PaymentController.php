<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    // ==========================================
    // Receive Payment — form
    // ==========================================
    public function create(Request $request)
    {
        $customer = $request->filled('customer_id')
            ? Customer::withSum('sales', 'due_amount')->findOrFail($request->customer_id)
            : null;

        $customers = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        // Who can be selected as the receiver of this money
        $auth = auth()->user();
        $receivers = User::where('is_active', true)
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('payments.create', compact('customer', 'customers', 'receivers'));
    }

    // ==========================================
    // Receive Payment — save
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'customer_id'         => 'required|exists:customers,id',
            'amount'              => 'required|numeric|min:0.01',
            'payment_method'      => 'required|string',
            'reference_no'        => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:500',
            'received_by_user_id' => 'nullable|exists:users,id',
            'received_by_name'    => 'nullable|string|max:100',
        ]);

        // If a system user is selected, clear the free-text name (and vice-versa)
        $receivedByUserId = $request->filled('received_by_user_id')
            ? (int) $request->received_by_user_id
            : null;

        $receivedByName = $receivedByUserId
            ? null
            : ($request->filled('received_by_name') ? $request->received_by_name : null);

        // Fallback to logged-in user if neither receiver field was provided
        if (!$receivedByUserId && !$receivedByName) {
            $receivedByUserId = auth()->id();
        }

        $payment = null;

        DB::transaction(function () use ($request, $receivedByUserId, $receivedByName, &$payment) {
            // 1. Save payment
            $payment = Payment::create([
                'customer_id'         => $request->customer_id,
                'amount'              => $request->amount,
                'payment_method'      => $request->payment_method,
                'reference_no'        => $request->reference_no,
                'notes'               => $request->notes,
                'received_by_user_id' => $receivedByUserId,
                'received_by_name'    => $receivedByName,
                'created_by'          => auth()->id(),
            ]);

            // 2. Clear oldest dues first
            $remainingAmount = (float) $request->amount;
            $sales = Sale::where('customer_id', $request->customer_id)
                ->where('due_amount', '>', 0)
                ->orderBy('created_at', 'asc')
                ->get();

            foreach ($sales as $sale) {
                if ($remainingAmount <= 0) break;

                if ($sale->due_amount <= $remainingAmount) {
                    $remainingAmount -= $sale->due_amount;
                    $sale->update([
                        'paid_amount' => $sale->paid_amount + $sale->due_amount,
                        'due_amount'  => 0,
                    ]);
                } else {
                    $sale->update([
                        'paid_amount' => $sale->paid_amount + $remainingAmount,
                        'due_amount'  => $sale->due_amount - $remainingAmount,
                    ]);
                    $remainingAmount = 0;
                }
            }
        });

        $redirectTo = $request->input('redirect_to');
        $fallbackRedirect = ($redirectTo && str_starts_with($redirectTo, url('/')))
            ? $redirectTo
            : route('customers.ledger', $request->customer_id);

        if ($request->boolean('print_receipt') && $payment) {
            return redirect()->route('payments.print', [
                'payment' => $payment->id,
                'back'    => $fallbackRedirect,
            ]);
        }

        return redirect($fallbackRedirect)
            ->with('success', 'Payment recorded successfully!')
            ->with('print_payment_id', $payment?->id);
    }

   public function index(Request $request)
{
    $filter   = $request->get('filter', 'all');
    $receiver = $request->get('receiver');
    $method   = $request->get('method');
    $search   = $request->get('search');

    $query = Payment::with(['customer', 'receiver', 'creator'])
        ->latest();

    // Period filter
    if ($filter === 'today') {
        $query->whereDate('created_at', today());
    } elseif ($filter === 'this_month') {
        $query->whereMonth('created_at', now()->month)
              ->whereYear('created_at', now()->year);
    }

    // Receiver filter
    if (!empty($receiver)) {
        $query->where('received_by_user_id', $receiver);
    }

    // Method filter
    if (!empty($method)) {
        $query->where('payment_method', $method);
    }

    // ⭐ SEARCH — customer name, phone, reference, notes
    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $q->where('reference_no', 'LIKE', "%{$search}%")
              ->orWhere('notes', 'LIKE', "%{$search}%")
              ->orWhere('received_by_name', 'LIKE', "%{$search}%")
              ->orWhereHas('customer', function ($c) use ($search) {
                  $c->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%");
              });
        });
    }

    $payments = $query->paginate(5, ['*'], 'payments_page')->withQueryString();

    // Totals
    $totalsBase = Payment::query();

    if ($filter === 'today') {
        $totalsBase->whereDate('created_at', today());
    } elseif ($filter === 'this_month') {
        $totalsBase->whereMonth('created_at', now()->month)
                   ->whereYear('created_at', now()->year);
    }
    if (!empty($receiver)) $totalsBase->where('received_by_user_id', $receiver);
    if (!empty($method))   $totalsBase->where('payment_method', $method);
    if (!empty($search)) {
        $totalsBase->where(function ($q) use ($search) {
            $q->where('reference_no', 'LIKE', "%{$search}%")
              ->orWhere('notes', 'LIKE', "%{$search}%")
              ->orWhere('received_by_name', 'LIKE', "%{$search}%")
              ->orWhereHas('customer', function ($c) use ($search) {
                  $c->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%");
              });
        });
    }

    $totalAmount = (float) (clone $totalsBase)->sum('amount');
    $totalCount  = (clone $totalsBase)->count();

    // ⭐ AJAX — return only the partial
    if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
        return response()
            ->view('payments.partials.table', compact('payments'))
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    $auth = auth()->user();
    $receivers = User::where('is_active', true)
        ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
        ->orderBy('name')
        ->get(['id', 'name']);

    $customersList = Customer::where('is_active', true)
        ->withSum('sales', 'due_amount')
        ->orderBy('name')
        ->get(['id', 'name', 'phone']);

    // Collector breakdown ("who receives payments") respecting period/method filters
    $collectorBase = Payment::with('receiver');
    if ($filter === 'today') {
        $collectorBase->whereDate('created_at', today());
    } elseif ($filter === 'this_month') {
        $collectorBase->whereMonth('created_at', now()->month)
                      ->whereYear('created_at', now()->year);
    }
    if (!empty($method)) {
        $collectorBase->where('payment_method', $method);
    }

    $collectorStats = $collectorBase->get()
        ->groupBy(function ($p) {
            return $p->received_by_user_id
                ? 'user:' . $p->received_by_user_id
                : 'name:' . ($p->received_by_name ?: 'Unknown');
        })
        ->map(function ($group) {
            $first = $group->first();
            return [
                'user_id' => $first->received_by_user_id,
                'name'    => $first->receivedByName() ?: ($first->creator->name ?? 'System'),
                'count'   => $group->count(),
                'total'   => (float) $group->sum('amount'),
            ];
        })
        ->sortByDesc('total')
        ->values();

    $dueAccounts = Customer::whereHas('sales', fn ($q) => $q->where('due_amount', '>', 0))
        ->withSum('sales', 'total_amount')
        ->withSum('sales', 'paid_amount')
        ->withSum('sales', 'due_amount')
        ->orderByDesc('sales_sum_due_amount')
        ->paginate(100, ['*'], 'due_acc_page')
        ->withQueryString();

    $clearedAccounts = Customer::has('sales')
        ->whereDoesntHave('sales', fn ($q) => $q->where('due_amount', '>', 0))
        ->withSum('sales', 'total_amount')
        ->withSum('sales', 'paid_amount')
        ->latest()
        ->paginate(100, ['*'], 'cleared_acc_page')
        ->withQueryString();

    return view('payments.index', compact(
        'payments', 'receivers', 'customersList', 'collectorStats', 'dueAccounts', 'clearedAccounts',
        'filter', 'receiver', 'method', 'totalAmount', 'totalCount'
    ));
}

    // ==========================================
    // Edit Payment — form
    // ==========================================
    public function edit(Payment $payment)
    {
        $payment->load(['customer', 'receiver', 'creator']);

        $customers = Customer::where('is_active', true)
            ->withSum('sales', 'due_amount')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $auth = auth()->user();
        $receivers = User::where('is_active', true)
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('payments.edit', compact('payment', 'customers', 'receivers'));
    }

    // ==========================================
    // Edit Payment — save (baqaya dobara calculate)
    // ==========================================
    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'customer_id'         => 'required|exists:customers,id',
            'amount'              => 'required|numeric|min:0.01',
            'payment_method'      => 'required|string',
            'payment_date'        => 'nullable|date',
            'reference_no'        => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:500',
            'received_by_user_id' => 'nullable|exists:users,id',
            'received_by_name'    => 'nullable|string|max:100',
        ]);

        $receivedByUserId = $request->filled('received_by_user_id')
            ? (int) $request->received_by_user_id
            : null;

        $receivedByName = $receivedByUserId
            ? null
            : ($request->filled('received_by_name') ? $request->received_by_name : null);

        if (!$receivedByUserId && !$receivedByName) {
            $receivedByUserId = $payment->received_by_user_id ?: auth()->id();
        }

        DB::transaction(function () use ($request, $payment, $receivedByUserId, $receivedByName) {
            $ledger = app(\App\Services\CustomerLedgerService::class);

            $oldCustomerId = (int) $payment->customer_id;
            $newCustomerId = (int) $request->customer_id;

            // Counter payments (paid_at_sale) edit se pehle derive karein —
            // warna nayi amount derivation ko badal degi
            $oldCustomer = Customer::findOrFail($oldCustomerId);
            $oldPaidAtSale = $ledger->derivePaidAtSale($oldCustomer);

            $newPaidAtSale = null;
            if ($newCustomerId !== $oldCustomerId) {
                $newCustomer = Customer::findOrFail($newCustomerId);
                $newPaidAtSale = $ledger->derivePaidAtSale($newCustomer);
            }

            $payment->update([
                'customer_id'         => $newCustomerId,
                'amount'              => $request->amount,
                'payment_method'      => $request->payment_method,
                'reference_no'        => $request->reference_no,
                'notes'               => $request->notes,
                'received_by_user_id' => $receivedByUserId,
                'received_by_name'    => $receivedByName,
            ]);

            // Payment ki date is system mein created_at hi hai
            if ($request->filled('payment_date')) {
                $payment->created_at = \Carbon\Carbon::parse($request->payment_date)
                    ->setTimeFrom($payment->created_at);
                $payment->save();
            }

            // Dono customers (agar customer badla ho) ka baqaya dobara calculate karein
            $ledger->recalculate($oldCustomer, $oldPaidAtSale);
            if ($newCustomerId !== $oldCustomerId) {
                $ledger->recalculate($newCustomer, $newPaidAtSale);
            }
        });

        return redirect()->route('payments.index')
            ->with('success', 'Payment update ho gayi — customer ka baqaya dobara calculate kar diya gaya hai.');
    }

    // ==========================================
    // Print payment receipt
    // ==========================================
    public function print(Payment $payment, Request $request)
    {
        $payment->load(['customer', 'receiver', 'creator']);

        $remainingDue = (float) ($payment->customer?->sales()->sum('due_amount') ?? 0);
        $previousDue  = $remainingDue + (float) $payment->amount;
        $backUrl      = $request->query('back');

        if (!$backUrl || !str_starts_with($backUrl, url('/'))) {
            $backUrl = route('payments.index');
        }

        return view('payments.print', compact('payment', 'remainingDue', 'previousDue', 'backUrl'));
    }

    // ==========================================
    // Delete payment (unchanged, but kept)
    // ==========================================
    public function destroy(Payment $payment)
    {
        $payment->delete();

        return back()->with('success', 'Payment deleted successfully.');
    }
}