<x-app-layout>
    @php
        $fmt = fn ($n) => abs($n - round($n)) < 0.01 ? number_format($n, 0) : number_format($n, 2);
        $isCleared = $currentDue <= 0.01;
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div dir="rtl" class="text-right sm:text-right">
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">کھاتہ اسٹیٹمنٹ</h2>
                <p class="text-sm text-slate-600 font-semibold mt-1">نام: {{ $customer->name }} · {{ $customer->phone ?? 'فون نمبر درج نہیں' }}</p>
            </div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ route('baqaya.whatsapp', $customer) }}"
                   class="inline-flex items-center gap-1.5 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2.5 rounded-xl font-black transition text-sm shadow-sm">
                    💬 واٹس ایپ کھاتہ سلپ
                </a>
                @if($currentDue > 0)
                    <button type="button"
                            onclick="openReceivePaymentModal({ customerId: {{ $customer->id }}, customerName: @js($customer->name), dueAmount: {{ (float) $currentDue }} })"
                            class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 text-sm">
                        + رقم وصول کریں
                    </button>
                @endif
                <a href="{{ route('baqaya.index') }}"
                   class="px-4 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-[#0A2540] hover:bg-slate-50 font-bold transition text-sm">
                    ← واپس جائیں
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" dir="rtl">
        @if(session('success'))
            <div class="bg-green-50 border-r-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-center justify-between gap-3 flex-wrap">
                <span>{{ session('success') }}</span>
                @if(session('print_payment_id'))
                    <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                        رسید پرنٹ کریں ←
                    </a>
                @endif
            </div>
        @endif

        {{-- 3 Pure Urdu Financial KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm text-center">
                <div class="text-xs font-black text-slate-500 mb-1">کل بل</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ number_format($totalSales, 0) }} روپے</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm text-center">
                <div class="text-xs font-black text-[#00A651] mb-1">کل وصولی</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">{{ number_format($totalPaid, 0) }} روپے</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] {{ $isCleared ? 'border-t-[#00A651]' : 'border-t-[#E11D2E]' }} shadow-sm text-center">
                <div class="text-xs font-black mb-1 {{ $isCleared ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                    موجودہ بقایا
                </div>
                <div class="text-2xl font-black tabular-nums {{ $isCleared ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                    {{ $isCleared ? 'کلیئر ✓' : (number_format($currentDue, 0) . ' روپے') }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- RIGHT IN RTL (5 COLS): PURE URDU KHATA RECOVERY TABLE (Fixed Equal Header & Cell Alignment) --}}
            <div class="xl:col-span-5 bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="px-5 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="font-black text-base text-white" style="color:#ffffff;">کھاتہ وصولی جدول</h3>
                        <p class="text-[11px] text-blue-200">تاریخ کے حساب سے وصولی اور بقایاجات</p>
                    </div>
                    <a href="{{ route('baqaya.whatsapp', $customer) }}"
                       class="px-3 py-1.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shrink-0">
                        سلپ شیئر کریں ←
                    </a>
                </div>

                <div class="p-4">
                    <div class="rounded-xl border-2 border-[#0A2540] overflow-hidden">
                        <table class="w-full table-fixed text-center border-collapse" dir="rtl">
                            <thead>
                                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <th class="w-1/3 py-3 px-2 text-base font-black border border-white/40 text-center text-white">تاریخ</th>
                                    <th class="w-1/3 py-3 px-2 text-base font-black border border-white/40 text-center text-white">وصول</th>
                                    <th class="w-1/3 py-3 px-2 text-base font-black border border-white/40 text-center text-white">بقایاجات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ledgerRows ?? [] as $row)
                                    <tr class="{{ !empty($row['is_opening']) ? 'bg-blue-50/70' : 'even:bg-slate-50' }}">
                                        <td class="w-1/3 py-2.5 px-2 font-mono text-xs sm:text-sm font-extrabold text-[#0A2540] border border-[#0A2540] text-center" dir="ltr">
                                            {{ $row['date'] }}
                                        </td>
                                        <td class="w-1/3 py-2.5 px-2 text-xs sm:text-sm font-black border border-[#0A2540] text-center {{ $row['payment'] === null ? 'text-slate-400' : 'text-[#00A651]' }}">
                                            {{ $row['payment'] === null ? '—' : $fmt($row['payment']) }}
                                        </td>
                                        <td class="w-1/3 py-2.5 px-2 text-xs sm:text-sm font-black border border-[#0A2540] text-center {{ $row['is_nil'] ? 'text-[#00A651]' : ($loop->last ? 'text-[#E11D2E]' : 'text-[#0A2540]') }}">
                                            {{ $row['is_nil'] ? 'کلیئر ✓' : $fmt($row['remaining']) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-8 text-sm font-bold text-slate-400 text-center border border-slate-300">کوئی اندراج موجود نہیں</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- LEFT IN RTL (7 COLS): PURE URDU INVOICE TRANSACTION HISTORY --}}
            <div class="xl:col-span-7 bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="px-5 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex items-center justify-between">
                    <h3 class="font-black text-base text-white" style="color:#ffffff;">بل اور حساب کی تفصیل</h3>
                    <span class="text-xs font-black text-blue-200">{{ $totalHistory }} بل</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-center border-collapse" dir="rtl">
                        <thead>
                            <tr class="bg-slate-100">
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300 w-14">نمبر</th>
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300">تاریخ</th>
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300">تفصیل</th>
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300">کل رقم</th>
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300">وصول</th>
                                <th class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-300">بقایا</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($history as $row)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-3 py-3 text-center text-xs font-black text-[#0A2540] border border-slate-200 tabular-nums">
                                    {{ $history->firstItem() + $loop->index }}
                                </td>
                                <td class="px-3 py-3 text-center text-xs text-gray-600 font-semibold border border-slate-200" dir="ltr">{{ $row['date']->format('j-n-y') }}</td>
                                <td class="px-3 py-3 text-center text-sm font-bold text-gray-900 border border-slate-200">
                                    @if(!empty($row['link']))
                                        <a href="{{ $row['link'] }}" class="text-[#0A2540] hover:text-[#E11D2E] hover:underline font-bold">{{ $row['description'] }}</a>
                                    @else
                                        {{ $row['description'] }}
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-center font-bold text-sm text-gray-900 border border-slate-200 tabular-nums">{{ number_format($row['amount'], 0) }}</td>
                                <td class="px-3 py-3 text-center font-bold text-sm text-[#00A651] border border-slate-200 tabular-nums">{{ number_format($row['paid'], 0) }}</td>
                                <td class="px-3 py-3 text-center font-black text-sm border border-slate-200 tabular-nums {{ $row['due'] > 0 ? 'text-[#E11D2E]' : 'text-[#00A651]' }}">
                                    {{ $row['due'] > 0 ? number_format($row['due'], 0) : 'کلیئر ✓' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <div class="text-base font-black text-gray-500">کوئی انوائس ریکارڈ موجود نہیں</div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($history->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                    {{ $history->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>

    @include('payments.partials.receive-modal')
</x-app-layout>
