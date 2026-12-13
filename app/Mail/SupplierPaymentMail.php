<?php

namespace App\Mail;

use App\Models\SiteSetting;
use App\Models\Supplier;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupplierPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $supplier;

    public function __construct(Supplier $supplier)
    {
        $this->supplier = $supplier;
    }

    public function envelope(): Envelope
    {
        $brand = SiteSetting::brandContext($this->supplier->tenant_id ?? null);

        return new Envelope(
            subject: 'Payment Receipt — ' . ($this->supplier->purchase_no ?? 'Purchase') . ' — ' . $brand['full_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.supplier-payment',
        );
    }
}