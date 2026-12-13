<?php

namespace App\Mail;

use App\Models\PurchasePayment;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PurchasePaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;

    public function __construct(PurchasePayment $payment)
    {
        $this->payment = $payment;
    }

    public function envelope(): Envelope
    {
        $brand = SiteSetting::brandContext($this->payment->tenant_id ?? ($this->payment->purchase->tenant_id ?? null));

        return new Envelope(
            subject: 'Payment Receipt — ' . $this->payment->purchase->purchase_no . ' — ' . $brand['full_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.purchase-payment',
        );
    }
}