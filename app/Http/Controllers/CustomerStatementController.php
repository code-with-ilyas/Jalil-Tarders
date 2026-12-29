<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerStatement;
use App\Services\CustomerLedgerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerStatementController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    /**
     * Customer ki statements list + nayi statement generate karne ka form.
     */
    public function index(Customer $customer)
    {
        $statements = $customer->statements()
            ->with('generatedBy')
            ->latest()
            ->paginate(100);

        $currentDue = (float) $customer->sales()->sum('due_amount');

        return view('customer-statements.index', compact('customer', 'statements', 'currentDue'));
    }

    /**
     * Statement generate karke save karein (snapshot totals ke sath).
     */
    public function store(Request $request, Customer $customer)
    {
        $request->validate([
            'period_from' => 'required|date',
            'period_to'   => 'required|date|after_or_equal:period_from',
        ]);

        $from = Carbon::parse($request->period_from)->startOfDay();
        $to = Carbon::parse($request->period_to)->endOfDay();

        $data = $this->ledger->statementData($customer, $from, $to);

        $statement = CustomerStatement::create([
            'customer_id'     => $customer->id,
            'period_from'     => $from->toDateString(),
            'period_to'       => $to->toDateString(),
            'opening_balance' => $data['opening_balance'],
            'total_sales'     => $data['total_sales'],
            'total_payments'  => $data['total_payments'],
            'total_returns'   => $data['total_returns'],
            'closing_balance' => $data['closing_balance'],
            'due_amount'      => max(0, $data['closing_balance']),
            'generated_by'    => auth()->id(),
        ]);

        return redirect()->route('customer-statements.show', $statement)
            ->with('success', 'Customer statement tayyar ho gayi!');
    }

    public function show(CustomerStatement $statement)
    {
        $data = $this->statementViewData($statement);

        return view('customer-statements.show', $data);
    }

    public function pdf(CustomerStatement $statement)
    {
        $data = $this->statementViewData($statement);
        $filename = 'statement-' . $statement->customer->name . '-' . $statement->period_from->format('Y-m-d') . '-to-' . $statement->period_to->format('Y-m-d') . '.pdf';
        $filename = preg_replace('/[^A-Za-z0-9\-_.]+/', '-', $filename);

        $pdf = Pdf::loadView('customer-statements.pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->download($filename);
    }

    public function print(CustomerStatement $statement)
    {
        $data = $this->statementViewData($statement);

        return view('customer-statements.print', $data);
    }

    /**
     * Statement ki lines hamesha ledger replay se banti hain taake
     * numbers customer ledger se milte rahen; totals saved snapshot se
     * cross-check ke liye view ko diye jate hain.
     */
    private function statementViewData(CustomerStatement $statement): array
    {
        $statement->load(['customer', 'generatedBy']);
        $customer = $statement->customer;

        $from = $statement->period_from->copy()->startOfDay();
        $to = $statement->period_to->copy()->endOfDay();

        $data = $this->ledger->statementData($customer, $from, $to);

        return [
            'statement'       => $statement,
            'customer'        => $customer,
            'lines'           => $data['lines'],
            'openingBalance'  => $data['opening_balance'],
            'closingBalance'  => $data['closing_balance'],
            'totalSales'      => $data['total_sales'],
            'totalPayments'   => $data['total_payments'],
            'totalReturns'    => $data['total_returns'],
            'rangeLabel'      => $from->format('d M Y') . ' – ' . $to->format('d M Y'),
        ];
    }
}
