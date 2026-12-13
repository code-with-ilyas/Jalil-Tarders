<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Receive Payment</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $customer->name ?? 'Select customer & collector' }}</p>
            </div>
            <a href="{{ route('payments.index') }}"
               class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                Back
            </a>
        </div>
    </x-slot>

    <div class="w-full max-w-lg mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-6 sm:p-8">

                @if($errors->any())
                    <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg text-sm">
                        <ul class="list-disc list-inside font-semibold space-y-0.5">
                            @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('payments.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ route('payments.index') }}">

                    @if($customer)
                        @php $custDue = (float) ($customer->sales_sum_due_amount ?? $customer->sales()->sum('due_amount')); @endphp
                        <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                        <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-black uppercase tracking-wider text-red-700">Total Due (Baqaya)</div>
                                <div class="text-lg font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($custDue, 2) }}</div>
                            </div>
                            <button type="button" onclick="document.getElementById('cp-amount').value='{{ number_format($custDue, 2, '.', '') }}'"
                                    class="px-3 py-1.5 rounded-lg bg-[#0A2540] text-white text-xs font-black">
                                Fill Full Due
                            </button>
                        </div>
                    @else
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Customer *</label>
                            <input type="text" id="cp-customer-search" oninput="filterCpCustomers(this.value)"
                                   placeholder="🔍 Quick search customer by name or phone..."
                                   class="w-full mb-2 px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#00A651] outline-none bg-white text-sm font-semibold text-[#0A2540]">
                            <select name="customer_id" id="cp-customer" required onchange="onCpCustomerChange()"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                                <option value="" data-due="0">— Select customer —</option>
                                @foreach($customers as $c)
                                    @php $cDue = (float) ($c->sales_sum_due_amount ?? 0); @endphp
                                    <option value="{{ $c->id }}" data-due="{{ $cDue }}" data-search="{{ strtolower(trim($c->name . ' ' . ($c->phone ?? ''))) }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>
                                        {{ $c->name }} @if($c->phone) ({{ $c->phone }}) @endif @if($cDue > 0) — Due: Rs. {{ number_format($cDue, 0) }} @endif
                                    </option>
                                @endforeach
                            </select>
                            <div id="cp-due-banner" class="hidden mt-2 rounded-xl bg-red-50 border border-red-200 px-3.5 py-2 flex items-center justify-between text-xs font-black text-[#E11D2E]">
                                <span>Total Due: <span id="cp-due-val">Rs. 0.00</span></span>
                                <button type="button" onclick="fillCpFull()" class="text-[#0A2540] underline">Fill Full</button>
                            </div>
                        </div>
                    @endif

                    {{-- Amount --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Amount (Rs.) *</label>
                        <input type="number" step="0.01" name="amount" id="cp-amount" value="{{ old('amount') }}" required
                               placeholder="e.g. 500"
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-black text-xl text-[#00A651]">
                    </div>

                    {{-- Method --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Payment Method *</label>
                        <select name="payment_method" required
                                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="easypaisa">Easypaisa</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    {{-- Received By --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                            Received By
                            <span class="text-xs font-normal text-gray-400">(who collected this money)</span>
                        </label>

                        <select name="received_by_user_id" id="received_by_user_id"
                                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                            <option value="">— Select system user —</option>
                            @foreach($receivers as $u)
                                <option value="{{ $u->id }}" {{ (string) old('received_by_user_id') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-xs font-black text-[#0A2540] uppercase shrink-0">or</span>
                            <input type="text"
                                   name="received_by_name"
                                   value="{{ old('received_by_name') }}"
                                   placeholder="Type a name (helper / non-user)"
                                   class="flex-1 px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">
                        </div>

                        <p class="text-xs text-gray-500 mt-1">
                            Pick a system user OR type a free name. If both are filled, the system user wins.
                        </p>
                    </div>

                    {{-- Reference --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Reference No (Optional)</label>
                        <input type="text" name="reference_no" value="{{ old('reference_no') }}"
                               placeholder="e.g. TXN-12345"
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Notes (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Partial payment"
                                  class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">{{ old('notes') }}</textarea>
                    </div>

                    {{-- Submit --}}
                    <div class="pt-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="submit"
                                class="w-full bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-3 rounded-xl font-black transition-all duration-300 shadow-lg shadow-green-200">
                            Save Payment ✓
                        </button>
                        <button type="submit" name="print_receipt" value="1"
                                class="w-full bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-3 rounded-xl font-black transition-all duration-300 shadow-lg shadow-slate-300">
                            Save &amp; Print 🖨️
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function filterCpCustomers(query) {
            const q = (query || '').trim().toLowerCase();
            const sel = document.getElementById('cp-customer');
            if (!sel) return;
            Array.from(sel.options).forEach((opt, idx) => {
                if (idx === 0) return;
                const hay = opt.getAttribute('data-search') || opt.textContent.toLowerCase();
                opt.hidden = q !== '' && !hay.includes(q);
            });
        }
        function onCpCustomerChange() {
            const sel = document.getElementById('cp-customer');
            const opt = sel && sel.options[sel.selectedIndex];
            const due = opt ? Number(opt.getAttribute('data-due') || 0) : 0;
            const banner = document.getElementById('cp-due-banner');
            const val = document.getElementById('cp-due-val');
            if (!sel || !sel.value) { banner.classList.add('hidden'); return; }
            banner.classList.remove('hidden');
            val.textContent = 'Rs. ' + due.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            window._cpDue = due;
        }
        function fillCpFull() {
            if (window._cpDue > 0) document.getElementById('cp-amount').value = window._cpDue.toFixed(2);
        }
    </script>
</x-app-layout>