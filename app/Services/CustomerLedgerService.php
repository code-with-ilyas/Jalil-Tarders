<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleReturn;
use Carbon\Carbon;

/**
 * Customer ledger ki dobara calculation.
 *
 * System mein baqaya sales.due_amount mein rehta hai:
 *   - Sale bante waqt paid_amount counter par mili raqam hai (Payment row nahi banti)
 *   - Baad ki payments PaymentController FIFO (purani sale pehle) allocate karta hai
 *   - Sale returns due ko seedha kam karte hain
 *
 * Payment edit ya statement ke liye allocation dobara chalani parti hai.
 * Counter par mili raqam (paid_at_sale) alag se store nahi hoti, is liye
 * use fixed-point replay se derive kiya jata hai:
 *   paid_at_sale = paid_amount − allocated_payments
 * aur allocation ki capacity = total − paid_at_sale − returns.
 * Do-teen iterations mein ye stable ho jata hai.
 */
class CustomerLedgerService
{
    /**
     * Customer ki tamam sales ke paid/due dobara calculate karke save karein.
     * Payment edit ke baad istemal hota hai — $paidAtSale pehle se derive
     * karke diya jaye to edit ke baad ki stale paid_amount derivation ko
     * kharab nahi karti.
     */
    public function recalculate(Customer $customer, ?array $paidAtSale = null): void
    {
        $replay = $this->replay($customer, $paidAtSale);

        foreach ($replay['sales'] as $saleId => $state) {
            Sale::where('id', $saleId)->lockForUpdate()->first()?->update([
                'paid_amount' => round($state['paid_at_sale'] + $state['allocated'], 2),
                'due_amount'  => round(max(0, $state['outstanding']), 2),
            ]);
        }
    }

    /**
     * Counter par mili raqam (paid_at_sale) per sale derive karein.
     * Payment edit se PEHLE call karein, warna edited amount derivation
     * ko badal dega.
     */
    public function derivePaidAtSale(Customer $customer): array
    {
        $replay = $this->replay($customer);

        $map = [];
        foreach ($replay['sales'] as $saleId => $state) {
            $map[$saleId] = $state['paid_at_sale'];
        }

        return $map;
    }

    /**
     * Poori ledger history chronological replay karein.
     *
     * Returns:
     *   lines: har event (sale/payment/return) running balance ke sath
     *   sales: per-sale final state (paid_at_sale, allocated, outstanding)
     *   closing_balance: Σ outstanding − advance (negative = customer advance)
     */
    public function replay(Customer $customer, ?array $paidAtSaleOverride = null): array
    {
        $sales = Sale::where('customer_id', $customer->id)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        $payments = Payment::where('customer_id', $customer->id)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        $returns = SaleReturn::where('customer_id', $customer->id)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        // Effective return reduction per sale (due kabhi negative nahi hota)
        $returnRed = [];
        foreach ($sales as $sale) {
            $returnRed[$sale->id] = max(0.0, (float) $sale->total_amount - (float) $sale->paid_amount - (float) $sale->due_amount);
        }

        // paid_at_sale derive karein (fixed-point) — override diya ho to wohi istemal karein.
        // Shuruaat 0 se karte hain taake payments FIFO (purani sale pehle) attribute hon,
        // bilkul waisay jaisay PaymentController::store allocate karta hai.
        $paidAtSale = [];
        foreach ($sales as $sale) {
            $paidAtSale[$sale->id] = $paidAtSaleOverride !== null
                ? (float) ($paidAtSaleOverride[$sale->id] ?? 0)
                : 0.0;
        }

        $allocated = [];
        for ($i = 0; $paidAtSaleOverride === null && $i < 20; $i++) {
            $result = $this->simulate($sales, $payments, $returns, $paidAtSale);
            $allocated = $result['allocated'];

            $stable = true;
            foreach ($sales as $sale) {
                $derived = max(0.0, (float) $sale->paid_amount - (float) ($allocated[$sale->id] ?? 0));
                if (abs($derived - $paidAtSale[$sale->id]) > 0.005) {
                    $paidAtSale[$sale->id] = $derived;
                    $stable = false;
                }
            }
            if ($stable) {
                break;
            }
        }

        // Final simulation derived paid_at_sale ke sath — lines isi se banti hain
        $final = $this->simulate($sales, $payments, $returns, $paidAtSale, true);

        $salesState = [];
        foreach ($sales as $sale) {
            $salesState[$sale->id] = [
                'paid_at_sale' => $paidAtSale[$sale->id],
                'allocated'    => (float) ($final['allocated'][$sale->id] ?? 0),
                'outstanding'  => (float) ($final['outstanding'][$sale->id] ?? 0),
            ];
        }

        return [
            'lines'           => $final['lines'],
            'sales'           => $salesState,
            'advance'         => $final['advance'],
            'closing_balance' => $final['closing_balance'],
        ];
    }

    /**
     * Aik simulation pass: events chronological order mein chalaye jate hain.
     * Sale: outstanding = total − paid_at_sale
     * Payment: FIFO allocate (purani sale pehle), bachi raqam = advance
     * Return: apni sale ka outstanding kam (floor 0), zyada = cash refund
     */
    private function simulate($sales, $payments, $returns, array $paidAtSale, bool $buildLines = false): array
    {
        $events = [];

        foreach ($sales as $sale) {
            $events[] = ['type' => 'sale', 'at' => $sale->created_at, 'seq' => 0, 'id' => $sale->id, 'model' => $sale];
        }
        foreach ($returns as $return) {
            $events[] = ['type' => 'return', 'at' => $return->created_at, 'seq' => 1, 'id' => $return->id, 'model' => $return];
        }
        foreach ($payments as $payment) {
            $events[] = ['type' => 'payment', 'at' => $payment->created_at, 'seq' => 2, 'id' => $payment->id, 'model' => $payment];
        }

        usort($events, function ($a, $b) {
            $cmp = $a['at'] <=> $b['at'];
            if ($cmp !== 0) return $cmp;
            $cmp = $a['seq'] <=> $b['seq'];
            if ($cmp !== 0) return $cmp;
            return $a['id'] <=> $b['id'];
        });

        $outstanding = [];
        $allocated = [];
        $advance = 0.0;
        $lines = [];
        $balance = 0.0;
        $saleOrder = [];

        foreach ($events as $event) {
            if ($event['type'] === 'sale') {
                $sale = $event['model'];
                $paidAt = (float) ($paidAtSale[$sale->id] ?? 0);
                $outstanding[$sale->id] = max(0.0, (float) $sale->total_amount - $paidAt);
                $allocated[$sale->id] = 0.0;
                $saleOrder[] = $sale->id;
                $balance += $outstanding[$sale->id];

                if ($buildLines) {
                    $lines[] = [
                        'date'        => $sale->created_at,
                        'type'        => 'sale',
                        'reference'   => $sale->invoice_no,
                        'description' => 'Sale ' . $sale->invoice_no,
                        'debit'       => (float) $sale->total_amount,
                        'credit'      => $paidAt,
                        'balance'     => $balance,
                    ];
                }
            } elseif ($event['type'] === 'return') {
                $return = $event['model'];
                $amount = (float) $return->total_return_amount;
                $saleId = $return->sale_id;
                $applied = 0.0;

                if (isset($outstanding[$saleId])) {
                    $applied = min($amount, $outstanding[$saleId]);
                    $outstanding[$saleId] -= $applied;
                    $balance -= $applied;
                }

                if ($buildLines) {
                    $lines[] = [
                        'date'        => $return->created_at,
                        'type'        => 'return',
                        'reference'   => $return->return_no,
                        'description' => 'Sale Return ' . $return->return_no . ($applied < $amount ? ' (baqi cash refund)' : ''),
                        'debit'       => 0.0,
                        'credit'      => $applied,
                        'balance'     => $balance,
                    ];
                }
            } else { // payment
                $payment = $event['model'];
                $remaining = (float) $payment->amount;

                foreach ($saleOrder as $saleId) {
                    if ($remaining <= 0) break;
                    if (($outstanding[$saleId] ?? 0) <= 0) continue;

                    $take = min($remaining, $outstanding[$saleId]);
                    $outstanding[$saleId] -= $take;
                    $allocated[$saleId] = ($allocated[$saleId] ?? 0) + $take;
                    $remaining -= $take;
                }

                if ($remaining > 0) {
                    $advance += $remaining;
                }
                $balance -= (float) $payment->amount;

                if ($buildLines) {
                    $lines[] = [
                        'date'        => $payment->created_at,
                        'type'        => 'payment',
                        'reference'   => $payment->reference_no ?: ('PAY-' . $payment->id),
                        'description' => 'Payment (' . $payment->payment_method . ')',
                        'debit'       => 0.0,
                        'credit'      => (float) $payment->amount,
                        'balance'     => $balance,
                    ];
                }
            }
        }

        return [
            'allocated'       => $allocated,
            'outstanding'     => $outstanding,
            'advance'         => $advance,
            'closing_balance' => $balance,
            'lines'           => $lines,
        ];
    }

    /**
     * Statement data: diye gaye period ke liye opening, lines aur totals.
     */
    public function statementData(Customer $customer, Carbon $from, Carbon $to): array
    {
        $replay = $this->replay($customer);

        $opening = 0.0;
        $lines = [];
        $totalSales = 0.0;
        $totalPayments = 0.0;
        $totalReturns = 0.0;

        foreach ($replay['lines'] as $line) {
            if ($line['date']->lt($from)) {
                $opening = $line['balance'];
                continue;
            }
            if ($line['date']->gt($to)) {
                break;
            }

            $lines[] = $line;

            if ($line['type'] === 'sale') {
                $totalSales += $line['debit'];
            } elseif ($line['type'] === 'payment') {
                $totalPayments += $line['credit'];
            } elseif ($line['type'] === 'return') {
                $totalReturns += $line['credit'];
            }
        }

        $closing = !empty($lines) ? end($lines)['balance'] : $opening;

        return [
            'opening_balance' => round($opening, 2),
            'lines'           => $lines,
            'total_sales'     => round($totalSales, 2),
            'total_payments'  => round($totalPayments, 2),
            'total_returns'   => round($totalReturns, 2),
            'closing_balance' => round($closing, 2),
        ];
    }
}
