<?php

namespace App\Http\Controllers;

use App\Mail\PurchasePaymentMail;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PurchasePaymentController extends Controller
{
    public function store(Request $request, Purchase $purchase)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01|max:' . $purchase->due_amount,
            'payment_method' => 'required|in:cash,bank,cheque,online',
            'reference_no'   => 'nullable|string|max:100',
            'paid_at'        => 'required|date',
            'notes'          => 'nullable|string',
        ]);

        $payment = null;

        DB::transaction(function () use ($request, $purchase, &$payment) {
            $payment = PurchasePayment::create([
                'purchase_id'    => $purchase->id,
                'supplier_id'    => $purchase->supplier_id,
                'amount'         => $request->amount,
                'payment_method' => $request->payment_method,
                'reference_no'   => $request->reference_no,
                'paid_at'        => $request->paid_at,
                'notes'          => $request->notes,
                'created_by'     => auth()->id(),
            ]);

            $purchase->recalculate();
        });

        // Send email after commit
        $emailSent = $this->sendPaymentEmail($payment);

        $message = $emailSent
            ? 'Payment record ho gayi & supplier ko email bhej diya!'
            : 'Payment record ho gayi (email skip — supplier ka valid email nahi).';

        return redirect()->route('purchases.show', $purchase)->with('success', $message);
    }

    public function destroy(PurchasePayment $payment)
    {
        $purchase = $payment->purchase;

        DB::transaction(function () use ($payment, $purchase) {
            $payment->delete();
            $purchase->recalculate();
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Payment delete ho gayi, balance recalculate ho gaya.');
    }

    private function sendPaymentEmail(PurchasePayment $payment): bool
    {
        $email = $payment->supplier?->email;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::info("Purchase Payment #{$payment->id}: No valid supplier email — skipping");
            return false;
        }

        try {
            Mail::to($email)->send(new PurchasePaymentMail($payment));
            $payment->update(['email_sent_at' => now()]);
            Log::info("Purchase Payment #{$payment->id}: Email sent to {$email}");
            return true;
        } catch (\Exception $e) {
            Log::error("Purchase Payment #{$payment->id}: Email failed — " . $e->getMessage());
            return false;
        }
    }
}