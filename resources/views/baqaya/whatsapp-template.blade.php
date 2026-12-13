@php
    $brand = \App\Models\SiteSetting::brandContext($customer->tenant_id ?? null);
@endphp
*🏪 {{ $brand['upper_name'] }}*  ┃  *📊 ACCOUNT STATEMENT*

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

*👤 Customer:*  {{ $customer->name }}
*📅 Date:*      {{ now()->format('d M, Y') }}
*📱 Phone:*     {{ $customer->phone ?? 'N/A' }}
*📊 Status:*    🔴 Pending

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Assalam-o-Alaikum *{{ $customer->name }}*,

*{{ $brand['full_name'] }}* ka aapke khate par hisaab mojood hai. Tafseel darj zail hai:

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
*🔴 PENDING INVOICES*
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

@foreach($pendingSales as $sale)
*🧾 Bill:*  {{ $sale->invoice_no }}
*🗓️ Date:*  {{ $sale->created_at->format('d M, Y') }}
*💵 Due:*   Rs. {{ number_format($sale->due_amount, 2) }}
─────────────
@endforeach

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
*💰 TOTAL BAQAYA:*  Rs. {{ number_format($dueAmount, 2) }}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

*📝 NOTE:*
Yeh raqam aapke *{{ $brand['full_name'] }}* account par baqaya hai. Shukriya!

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
*💳 PAYMENT & SUPPORT*
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

*📱 Phone / Account*
{{ $brand['phone'] ?: 'N/A' }}

*🏦 Account Title*
{{ $brand['full_name'] }}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

_Shukriya!_
*✉️ {{ $brand['full_name'] }} Team*
📞 {{ $brand['phone'] ?: '' }}@if($brand['email']) · ✉️ {{ $brand['email'] }}@endif