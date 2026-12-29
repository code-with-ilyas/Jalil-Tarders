<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class BaqayaController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->filled('search') ? trim((string) $request->search) : '';

        $applySearch = function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            }
        };

        // 1. Due Customers (due_amount > 0)
        $dueQuery = Customer::whereHas('sales', function ($q) {
            $q->where('due_amount', '>', 0);
        });
        $applySearch($dueQuery);

        $customers = (clone $dueQuery)
            ->withSum('sales', 'due_amount')
            ->orderByDesc('sales_sum_due_amount')
            ->paginate(100, ['*'], 'due_page')
            ->withQueryString();

        // 2. Cleared Customers (had sales, all dues <= 0)
        $clearedQuery = Customer::has('sales')
            ->whereDoesntHave('sales', function ($q) {
                $q->where('due_amount', '>', 0);
            });
        $applySearch($clearedQuery);

        $clearedCustomers = (clone $clearedQuery)
            ->withSum('sales', 'total_amount')
            ->withSum('sales', 'paid_amount')
            ->latest()
            ->paginate(100, ['*'], 'cleared_page')
            ->withQueryString();

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('baqaya.partials.table', compact('customers', 'clearedCustomers'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        $totalBaqaya = (float) (clone $dueQuery)->withSum('sales', 'due_amount')->get()->sum('sales_sum_due_amount');
        $totalCustomers = $customers->total();
        $totalCleared = $clearedCustomers->total();

        return view('baqaya.index', compact(
            'customers', 'clearedCustomers', 'totalBaqaya', 'totalCustomers', 'totalCleared'
        ));
    }

    /**
     * Pending Dues (Baqaya Udhar) A4 print — sirf pending dues walay
     * customers, customer name ke saath. Cleared accounts print nahi honge.
     * Screen par live search laga ho to print bhi wahi filtered pending
     * dues dikhayega. Tenant isolation Customer model ke global scope se
     * waisi hi rahegi — doosre account ka data print nahi hoga.
     */
    public function pendingPrint(Request $request)
    {
        $search = $request->filled('search') ? trim((string) $request->search) : '';

        $customers = Customer::whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->withSum('sales', 'due_amount')
            ->orderByDesc('sales_sum_due_amount')
            ->get();

        $totalPending = (float) $customers->sum('sales_sum_due_amount');

        return view('baqaya.pending-print', compact('customers', 'totalPending', 'search'));
    }

    public function show(Customer $customer)
    {
        $salesAll = $customer->sales()->latest()->get();

        $history = collect();
        foreach ($salesAll as $sale) {
            $history->push([
                'date'        => $sale->created_at,
                'type'        => 'sale',
                'description' => 'بل نمبر #' . $sale->invoice_no,
                'amount'      => $sale->total_amount,
                'paid'        => $sale->paid_amount,
                'due'         => $sale->due_amount,
                'link'        => route('sales.show', $sale),
            ]);
        }

        $history = $history->sortByDesc('date')->values();

        $page = request()->get('page', 1);
        $perPage = 15;
        $total = $history->count();

        $paginatedHistory = new \Illuminate\Pagination\LengthAwarePaginator(
            $history->forPage($page, $perPage)->values(),
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $totalSales = $salesAll->sum('total_amount');
        $totalPaid  = $salesAll->sum('paid_amount');
        $currentDue = $totalSales - $totalPaid;
        $ledger     = $this->buildBaqayaLedgerData($customer);

        return view('baqaya.show', [
            'customer'     => $customer,
            'history'      => $paginatedHistory,
            'totalHistory' => $total,
            'totalSales'   => $totalSales,
            'totalPaid'    => $totalPaid,
            'currentDue'   => $currentDue,
            'ledgerRows'   => $ledger['rows'],
        ]);
    }

    /**
     * Clean White Page Baqaya Ledger Slip with Logo & Date-wise Urdu/English Payment Breakdown.
     */
    public function whatsappSlip(Customer $customer)
    {
        $ledger   = $this->buildBaqayaLedgerData($customer);
        $waPhone  = $this->formatWhatsAppPhone($customer->phone);
        $urduText = $this->buildUrduBaqayaMessage($customer, $ledger);
        $waLink   = $waPhone
            ? 'https://api.whatsapp.com/send?phone=' . $waPhone . '&text=' . rawurlencode($urduText)
            : null;

        return view('baqaya.whatsapp', [
            'customer'   => $customer,
            'totalBilled'=> $ledger['total_billed'],
            'totalPaid'  => $ledger['total_paid'],
            'dueAmount'  => $ledger['current_due'],
            'ledgerRows' => $ledger['rows'],
            'waPhone'    => $waPhone,
            'urduText'   => $urduText,
            'waLink'     => $waLink,
        ]);
    }

    /**
     * JSON endpoint returning pure Urdu WhatsApp text link (used by Send All Reminders).
     */
    public function whatsappLink(Customer $customer)
    {
        $waPhone = $this->formatWhatsAppPhone($customer->phone);

        if (!$waPhone) {
            return response()->json(['error' => 'Customer phone number missing.'], 400);
        }

        $ledger = $this->buildBaqayaLedgerData($customer);
        $text   = $this->buildUrduBaqayaMessage($customer, $ledger);
        $waLink = 'https://api.whatsapp.com/send?phone=' . $waPhone . '&text=' . rawurlencode($text);

        return response()->json([
            'success' => true,
            'link'    => $waLink,
            'message' => $text,
        ]);
    }

    /**
     * One-click redirect directly to WhatsApp with the pure Urdu Baqaya SMS.
     */
    public function whatsappDirect(Customer $customer)
    {
        $waPhone = $this->formatWhatsAppPhone($customer->phone);

        if (!$waPhone) {
            return redirect()->back()->with('error', 'Customer phone number missing.');
        }

        $ledger = $this->buildBaqayaLedgerData($customer);
        $text   = $this->buildUrduBaqayaMessage($customer, $ledger);
        $waLink = 'https://api.whatsapp.com/send?phone=' . $waPhone . '&text=' . rawurlencode($text);

        return redirect()->away($waLink);
    }

    /**
     * Build running Opening Total -> Date-wise Payment Recovery -> Remaining Balance (Nil at 0).
     */
    private function buildBaqayaLedgerData(Customer $customer): array
    {
        $totalBilled = (float) $customer->sales()->sum('total_amount');
        $currentDue  = max(0.0, (float) $customer->sales()->sum('due_amount'));
        $totalPaid   = max(0.0, round($totalBilled - $currentDue, 2));

        $firstSaleDate = $customer->sales()->orderBy('created_at')->value('created_at');
        $openingDate   = $firstSaleDate ? \Carbon\Carbon::parse($firstSaleDate)->format('j-n-y') : now()->format('j-n-y');

        $payments = $customer->payments()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $sumPaymentRows = (float) $payments->sum('amount');
        // Any amount paid directly on invoice at sale creation (not in payments table)
        $spotPaid = max(0.0, round($totalPaid - $sumPaymentRows, 2));

        $rows = [];
        $runningBalance = $totalBilled;

        if ($totalBilled > 0.01) {
            $rows[] = [
                'date'       => $openingDate,
                'payment'    => null,
                'remaining'  => $runningBalance,
                'is_nil'     => $runningBalance <= 0.01,
                'is_opening' => true,
                'note'       => null,
            ];
        }

        if ($spotPaid > 0.01) {
            $runningBalance = max(0.0, round($runningBalance - $spotPaid, 2));
            $rows[] = [
                'date'       => $openingDate,
                'payment'    => $spotPaid,
                'remaining'  => $runningBalance,
                'is_nil'     => $runningBalance <= 0.01,
                'is_opening' => false,
                'note'       => 'Cash at Sale',
            ];
        }

        foreach ($payments as $pay) {
            $amt = (float) $pay->amount;
            $runningBalance = max(0.0, round($runningBalance - $amt, 2));
            $rows[] = [
                'date'       => $pay->created_at ? $pay->created_at->format('j-n-y') : now()->format('j-n-y'),
                'payment'    => $amt,
                'remaining'  => $runningBalance,
                'is_nil'     => $runningBalance <= 0.01,
                'is_opening' => false,
                'note'       => $pay->payment_method ? strtoupper($pay->payment_method) : null,
            ];
        }

        return [
            'total_billed' => $totalBilled,
            'total_paid'   => $totalPaid,
            'current_due'  => $currentDue,
            'rows'         => $rows,
        ];
    }

    private function formatNum(float $num): string
    {
        return abs($num - round($num)) < 0.01
            ? number_format($num, 0)
            : number_format($num, 2);
    }

    private function formatWhatsAppPhone(?string $rawPhone): ?string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        if ($phone === '') {
            return null;
        }
        if (str_starts_with($phone, '0')) {
            $phone = '92' . substr($phone, 1);
        } elseif (strlen($phone) === 10 && str_starts_with($phone, '3')) {
            $phone = '92' . $phone;
        }

        return $phone;
    }

    private function padFigure(string $text, int $targetLen, string $align = 'right'): string
    {
        $len = mb_strlen($text, 'UTF-8');
        $pad = max(0, $targetLen - $len);
        if ($pad === 0) {
            return $text;
        }
        $fig = "\u{2007}"; // Unicode Figure Space = exact width of one digit 0-9
        if ($align === 'center') {
            $left  = intdiv($pad, 2);
            $right = $pad - $left;
            return str_repeat($fig, $left) . $text . str_repeat($fig, $right);
        }
        return str_repeat($fig, $pad) . $text;
    }

    private function buildUrduBaqayaMessage(Customer $customer, array $ledger): string
    {
        $brand     = \App\Models\SiteSetting::brandContext($customer->tenant_id ?? null);
        $brandName = $brand['full_name'];
        $totalStr  = $this->formatNum($ledger['total_billed']);
        $paidStr   = $this->formatNum($ledger['total_paid']);
        $dueNum    = $this->formatNum($ledger['current_due']);
        $rows      = $ledger['rows'];

        $rlm     = "\u{200F}";
        $lri     = "\u{2066}";
        $pdi     = "\u{2069}";
        $divider = $rlm . '━━━━━━━━━━━━━━━━━━━';
        $rowLine = $rlm . '───────────────────';

        $lines = [];
        $lines[] = $rlm . "*{$brandName}* — *کھاتہ / بقایا اسٹیٹمنٹ*";
        $lines[] = $divider;
        $lines[] = $rlm . "👤 *نام:* {$customer->name}";
        if (!empty($customer->phone)) {
            $lines[] = $rlm . "📱 *موبائل:* {$lri}{$customer->phone}{$pdi}";
        }

        if ($ledger['total_paid'] <= 0.01) {
            $lines[] = $rlm . "آپ کے اوپر {$brandName} کے *{$lri}{$totalStr}/-{$pdi}* روپے بقایا ہیں۔";
        } else {
            $lines[] = $rlm . "آپ کے اوپر {$brandName} کے *{$lri}{$totalStr}/-{$pdi}* روپے بقایا تھے۔";
        }

        if (!empty($rows)) {
            $displayRows = count($rows) > 22
                ? array_merge([$rows[0]], array_slice($rows, -20))
                : $rows;

            $maxDate = 8;
            $maxPay  = 5;
            $maxRem  = 5;
            foreach ($displayRows as $row) {
                $maxDate = max($maxDate, mb_strlen((string) $row['date'], 'UTF-8'));
                if ($row['payment'] !== null) {
                    $maxPay = max($maxPay, mb_strlen($this->formatNum((float) $row['payment']), 'UTF-8'));
                }
                if (!$row['is_nil']) {
                    $maxRem = max($maxRem, mb_strlen($this->formatNum((float) $row['remaining']), 'UTF-8'));
                }
            }

            // Strong RLM around heavy ┃ keeps pure RTL order on both Header & Data rows:
            // Right = تاریخ | Middle = وصول | Left = بقایاجات
            $vSep = "{$rlm}  ┃  {$rlm}";

            $lines[] = $divider;
            $lines[] = "{$rlm}*تاریخ*{$vSep}*وصول*{$vSep}*بقایاجات*";
            $lines[] = $divider;

            $lastIdx = count($displayRows) - 1;
            foreach ($displayRows as $idx => $row) {
                $dRaw  = $this->padFigure((string) $row['date'], $maxDate, 'right');
                $pRaw  = $row['payment'] === null
                    ? $this->padFigure('—', $maxPay, 'center')
                    : $this->padFigure($this->formatNum((float) $row['payment']), $maxPay, 'right');
                $rCell = $row['is_nil']
                    ? 'کلیئر ✓'
                    : "{$lri}" . $this->padFigure($this->formatNum((float) $row['remaining']), $maxRem, 'right') . "{$pdi}";

                $dCell = "{$lri}{$dRaw}{$pdi}";
                $pCell = "{$lri}{$pRaw}{$pdi}";

                $lines[] = "{$rlm}{$dCell}{$vSep}{$pCell}{$vSep}{$rCell}";
                if ($idx < $lastIdx) {
                    $lines[] = $rowLine;
                }
            }
        }

        $lines[] = $divider;
        $lines[] = $rlm . "💰 *کل بل:* {$lri}{$totalStr}{$pdi} روپے";
        $lines[] = $rlm . "✅ *کل وصول:* {$lri}{$paidStr}{$pdi} روپے";

        if ($ledger['current_due'] <= 0.01) {
            $lines[] = $rlm . "🎉 *حساب:* آپ کا تمام حساب کلیئر ہو چکا ہے۔ شکریہ!";
        } elseif ($ledger['total_paid'] <= 0.01) {
            $lines[] = $rlm . "📌 *کل بقایا:* *{$lri}{$dueNum}/-{$pdi}* روپے";
        } else {
            $lines[] = $rlm . "📌 *موجودہ بقایا:* *{$lri}{$dueNum}/-{$pdi}* روپے";
        }
        $lines[] = $divider;

        $lines[] = $rlm . "شکریہ! *{$brandName}*";
        if (!empty($brand['phone'])) {
            $lines[] = $rlm . "📞 {$lri}{$brand['phone']}{$pdi}";
        }

        return implode("\n", $lines);
    }
}
