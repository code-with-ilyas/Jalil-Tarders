<?php

namespace App\Mail;

use App\Models\Sale;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SaleInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public $sale;

    public function __construct(Sale $sale)
    {
        $this->sale = $sale;
    }

    public function envelope(): Envelope
    {
        $brand = SiteSetting::brandContext($this->sale->tenant_id ?? null);

        return new Envelope(
            subject: 'Invoice #' . $this->sale->invoice_no . ' — ' . $brand['full_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sale-invoice',
        );
    }
}