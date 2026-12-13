{{-- Simple Receive Payment Modal (Shared across Payments, Baqaya, Ledger & Driver Dashboards) --}}
@php
    $rpmAuth = auth()->user();
    $modalReceivers = $receivers ?? \App\Models\User::where('is_active', true)
        ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
        ->when($rpmAuth && !$rpmAuth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $rpmAuth->tenant_id))
        ->orderBy('name')
        ->get(['id', 'name']);
    $modalCustomers = $customersList ?? \App\Models\Customer::where('is_active', true)
        ->withSum('sales', 'due_amount')
        ->orderBy('name')
        ->get(['id', 'name', 'phone']);
@endphp

<div id="receive-payment-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
     onclick="if(event.target === this) closeReceivePaymentModal()">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#E11D2E] to-[#00A651]"></div>

        {{-- Full White Header Text --}}
        <div class="bg-[#0A2540] px-5 py-4 flex items-center justify-between border-b-2 border-[#E11D2E]">
            <div>
                <h3 class="text-base font-black text-white leading-tight" style="color:#ffffff;">Receive Payment</h3>
                <p id="rpm-subtitle" class="text-[11px] font-semibold text-white mt-0.5">Search customer, live balance &amp; print receipt</p>
            </div>
            <button type="button" onclick="closeReceivePaymentModal()"
                    class="w-8 h-8 rounded-lg bg-white/10 hover:bg-[#E11D2E] text-white flex items-center justify-center transition"
                    aria-label="Close modal">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('payments.store') }}" id="rpm-form" class="p-5 space-y-3.5" onsubmit="return validateRpmForm(event)">
            @csrf
            <input type="hidden" name="redirect_to" id="rpm-redirect" value="{{ url()->current() }}">
            <input type="hidden" name="customer_id" id="rpm-customer-id" value="">

            {{-- Searchable Customer Selector or Locked Customer Banner --}}
            <div id="rpm-customer-select-wrap" class="relative">
                <label for="rpm-customer-search" class="block text-xs font-bold text-[#0A2540] mb-1">
                    Search &amp; Select Customer *
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540] pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="rpm-customer-search"
                           autocomplete="off"
                           placeholder="Type customer name or phone..."
                           onfocus="openRpmDropdown()"
                           oninput="filterRpmCustomers()"
                           class="w-full pl-10 pr-9 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-sm font-bold text-[#0A2540]">
                    <button type="button"
                            id="rpm-customer-clear"
                            onclick="clearRpmCustomer()"
                            title="Clear selection"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-200 hover:bg-[#E11D2E] text-slate-600 hover:text-white flex items-center justify-center text-xs font-black transition">
                        ×
                    </button>
                </div>

                <div id="rpm-customer-error" class="hidden text-[11px] font-bold text-[#E11D2E] mt-1">
                    Please select a customer from the list.
                </div>

                {{-- Searchable Results List --}}
                <div id="rpm-customer-dropdown"
                     class="hidden absolute left-0 right-0 mt-1.5 max-h-52 overflow-y-auto rounded-xl border-2 border-[#0A2540]/20 bg-white shadow-2xl z-30 divide-y divide-slate-100">
                    @forelse($modalCustomers as $mc)
                        @php $mcDue = max(0, (float) ($mc->sales_sum_due_amount ?? 0)); @endphp
                        <button type="button"
                                class="rpm-cust-item w-full text-left px-3.5 py-2.5 hover:bg-slate-50 flex items-center justify-between gap-2 transition"
                                data-id="{{ $mc->id }}"
                                data-name="{{ $mc->name }}"
                                data-phone="{{ $mc->phone ?? '' }}"
                                data-due="{{ $mcDue }}"
                                data-search="{{ strtolower(trim($mc->name . ' ' . ($mc->phone ?? ''))) }}"
                                onclick="selectRpmCustomer(this)">
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-[#0A2540] truncate">{{ $mc->name }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 truncate">{{ $mc->phone ?: 'No phone' }}</div>
                            </div>
                            @if($mcDue > 0)
                                <span class="shrink-0 px-2 py-0.5 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[10px] font-black tabular-nums">
                                    Rs. {{ number_format($mcDue, 0) }}
                                </span>
                            @else
                                <span class="shrink-0 px-2 py-0.5 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black">
                                    Cleared
                                </span>
                            @endif
                        </button>
                    @empty
                        <div class="px-4 py-4 text-xs text-center font-semibold text-slate-400">No active customers found.</div>
                    @endforelse
                    <div id="rpm-no-match" class="hidden px-4 py-4 text-xs text-center font-bold text-slate-400">
                        No matching customer found.
                    </div>
                </div>
            </div>

            <div id="rpm-customer-locked" class="hidden rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Customer</div>
                    <div id="rpm-customer-name" class="text-sm font-black text-[#0A2540]"></div>
                </div>
                <span class="text-xs font-black text-[#00A651] bg-green-50 border border-green-200 px-2.5 py-1 rounded-full">Selected</span>
            </div>

            {{-- Live Total Due & Remaining Balance Preview --}}
            <div id="rpm-balance-box" class="hidden rounded-xl bg-red-50 border border-red-200 p-3 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-red-700">Total Due (Baqaya)</div>
                        <div id="rpm-total-due" class="text-base font-black text-[#E11D2E] tabular-nums">Rs. 0.00</div>
                    </div>
                    <button type="button" onclick="fillFullDueAmount()"
                            class="px-3 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white text-[11px] font-black transition">
                        Fill Full Due
                    </button>
                </div>
                <div class="flex items-center justify-between text-xs pt-1 border-t border-red-200">
                    <span class="font-bold text-slate-600">Remaining After Payment:</span>
                    <span id="rpm-remaining-due" class="font-black text-[#0A2540] tabular-nums">Rs. 0.00</span>
                </div>
            </div>

            {{-- Amount + Method --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#0A2540] mb-1">Receive Amount (Rs.) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="rpm-amount" required oninput="updateRpmRemaining()"
                           placeholder="e.g. 5000"
                           class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-black text-lg text-[#00A651]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0A2540] mb-1">Method *</label>
                    <select name="payment_method" id="rpm-method" required
                            class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-sm font-bold text-gray-900">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
            </div>

            {{-- Received By --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-bold text-[#0A2540]">Received By (Kis ne li?)</label>
                    <button type="button" onclick="toggleOtherReceiver()" id="rpm-other-btn"
                            class="text-[11px] font-bold text-[#E11D2E] hover:underline">
                        + Custom Name
                    </button>
                </div>

                <select name="received_by_user_id" id="rpm-receiver-user"
                        class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-sm font-bold text-gray-900">
                    @foreach($modalReceivers as $u)
                        <option value="{{ $u->id }}" {{ (int) auth()->id() === (int) $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="received_by_name" id="rpm-receiver-name"
                       placeholder="Helper / collector name..."
                       class="hidden w-full mt-2 px-3.5 py-2 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white text-sm font-semibold text-gray-900">
            </div>

            {{-- Simple Notes --}}
            <div>
                <label class="block text-xs font-bold text-[#0A2540] mb-1">Notes (Optional)</label>
                <input type="text" name="notes" id="rpm-notes" placeholder="e.g. Baqaya recovered"
                       class="w-full px-3.5 py-2 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white text-sm font-medium text-gray-900">
            </div>

            {{-- Buttons --}}
            <div class="flex items-center gap-2 pt-2 flex-wrap">
                <button type="button" onclick="closeReceivePaymentModal()"
                        class="px-3.5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-xs sm:text-sm transition">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white py-2.5 px-4 rounded-xl font-black text-xs sm:text-sm shadow-lg shadow-green-200 transition">
                    Save ✓
                </button>
                <button type="submit" name="print_receipt" value="1"
                        class="flex-1 bg-[#0A2540] hover:bg-[#123A62] text-white py-2.5 px-4 rounded-xl font-black text-xs sm:text-sm shadow-lg shadow-slate-300 transition">
                    Save &amp; Print 🖨️
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window._rpmCurrentDue = 0;

    function openReceivePaymentModal(opts = {}) {
        const modal = document.getElementById('receive-payment-modal');
        const idInput = document.getElementById('rpm-customer-id');
        const searchInput = document.getElementById('rpm-customer-search');
        const clearBtn = document.getElementById('rpm-customer-clear');
        const errEl = document.getElementById('rpm-customer-error');
        const selectWrap = document.getElementById('rpm-customer-select-wrap');
        const lockedWrap = document.getElementById('rpm-customer-locked');
        const nameEl = document.getElementById('rpm-customer-name');
        const amountEl = document.getElementById('rpm-amount');

        errEl.classList.add('hidden');

        if (opts.customerId) {
            idInput.value = String(opts.customerId);
            nameEl.textContent = opts.customerName || 'Customer #' + opts.customerId;
            window._rpmCurrentDue = Math.max(0, Number(opts.dueAmount || 0));
            selectWrap.classList.add('hidden');
            lockedWrap.classList.remove('hidden');
            amountEl.value = window._rpmCurrentDue > 0 ? window._rpmCurrentDue.toFixed(2) : '';
        } else {
            idInput.value = '';
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            window._rpmCurrentDue = 0;
            selectWrap.classList.remove('hidden');
            lockedWrap.classList.add('hidden');
            amountEl.value = '';
            filterRpmCustomers();
            closeRpmDropdown();
        }

        document.getElementById('rpm-receiver-name').classList.add('hidden');
        document.getElementById('rpm-receiver-name').value = '';
        document.getElementById('rpm-receiver-user').value = '{{ auth()->id() }}';
        document.getElementById('rpm-other-btn').textContent = '+ Custom Name';
        document.getElementById('rpm-notes').value = '';

        renderRpmBalanceBox();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            if (!opts.customerId) searchInput.focus();
            else amountEl.focus();
        }, 60);
    }

    function openRpmDropdown() {
        const dropdown = document.getElementById('rpm-customer-dropdown');
        if (dropdown) {
            dropdown.classList.remove('hidden');
            filterRpmCustomers();
        }
    }

    function closeRpmDropdown() {
        const dropdown = document.getElementById('rpm-customer-dropdown');
        if (dropdown) dropdown.classList.add('hidden');
    }

    function filterRpmCustomers() {
        const q = (document.getElementById('rpm-customer-search').value || '').trim().toLowerCase();
        const items = document.querySelectorAll('#rpm-customer-dropdown .rpm-cust-item');
        const clearBtn = document.getElementById('rpm-customer-clear');
        const noMatch = document.getElementById('rpm-no-match');
        const dropdown = document.getElementById('rpm-customer-dropdown');

        clearBtn.classList.toggle('hidden', q.length === 0 && !document.getElementById('rpm-customer-id').value);

        let visibleCount = 0;
        items.forEach(item => {
            const hay = item.getAttribute('data-search') || '';
            const show = q === '' || hay.includes(q);
            item.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (noMatch) {
            noMatch.classList.toggle('hidden', visibleCount > 0 || items.length === 0);
        }
        if (dropdown && q !== '') {
            dropdown.classList.remove('hidden');
        }
    }

    function selectRpmCustomer(btn) {
        const id = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name') || '';
        const phone = btn.getAttribute('data-phone') || '';
        const due = Math.max(0, Number(btn.getAttribute('data-due') || 0));

        document.getElementById('rpm-customer-id').value = id;
        document.getElementById('rpm-customer-search').value = phone ? `${name} (${phone})` : name;
        document.getElementById('rpm-customer-clear').classList.remove('hidden');
        document.getElementById('rpm-customer-error').classList.add('hidden');

        window._rpmCurrentDue = due;
        const amountEl = document.getElementById('rpm-amount');
        amountEl.value = due > 0 ? due.toFixed(2) : '';

        closeRpmDropdown();
        renderRpmBalanceBox();
        amountEl.focus();
    }

    function clearRpmCustomer() {
        document.getElementById('rpm-customer-id').value = '';
        document.getElementById('rpm-customer-search').value = '';
        document.getElementById('rpm-customer-clear').classList.add('hidden');
        document.getElementById('rpm-amount').value = '';
        window._rpmCurrentDue = 0;
        renderRpmBalanceBox();
        openRpmDropdown();
        document.getElementById('rpm-customer-search').focus();
    }

    function validateRpmForm(event) {
        const customerId = document.getElementById('rpm-customer-id').value;
        if (!customerId) {
            event.preventDefault();
            document.getElementById('rpm-customer-error').classList.remove('hidden');
            openRpmDropdown();
            document.getElementById('rpm-customer-search').focus();
            return false;
        }
        if (window.JTDriverOffline && !navigator.onLine) {
            event.preventDefault();
            const amount = parseFloat(document.getElementById('rpm-amount')?.value || 0);
            if (!amount || amount <= 0) {
                alert('Valid payment amount enter karein.');
                return false;
            }
            const form = document.getElementById('rpm-form');
            const method = form.querySelector('[name="payment_method"]')?.value || 'cash';
            const notes = form.querySelector('[name="notes"]')?.value || '';
            const recvName = document.getElementById('rpm-receiver-name')?.value || '';
            const custName = document.getElementById('rpm-customer-search')?.value || document.getElementById('rpm-locked-name')?.textContent || 'Customer';
            const isTemp = String(customerId).startsWith('tmp-');

            window.JTDriverOffline.enqueue('payment', {
                customer_id:        isTemp ? null : customerId,
                temp_customer_id:   isTemp ? customerId : null,
                amount:             amount,
                payment_method:     method,
                notes:              notes,
                received_by_name:   recvName,
                offline_created_at: new Date().toISOString()
            }, {
                customer_name: custName,
                amount: amount
            }).then(() => {
                closeReceivePaymentModal();
                document.getElementById('rpm-amount').value = '';
                if (window.toastr) toastr.success('✓ Offline payment save ho gayi! Net ON hotay hi sync hogi.');
                else alert('Offline payment save ho gayi! Net ON hotay hi auto-upload ho jayegi.');
            });
            return false;
        }
        return true;
    }

    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('rpm-customer-select-wrap');
        if (wrap && !wrap.contains(e.target)) {
            closeRpmDropdown();
        }
    });

    function renderRpmBalanceBox() {
        const box = document.getElementById('rpm-balance-box');
        const totalEl = document.getElementById('rpm-total-due');
        const idInput = document.getElementById('rpm-customer-id');
        const hasCustomer = Boolean(idInput.value);

        if (!hasCustomer) {
            box.classList.add('hidden');
            return;
        }

        box.classList.remove('hidden');
        totalEl.textContent = 'Rs. ' + Number(window._rpmCurrentDue).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        updateRpmRemaining();
    }

    function updateRpmRemaining() {
        const amountEl = document.getElementById('rpm-amount');
        const remEl = document.getElementById('rpm-remaining-due');
        const entered = Math.max(0, Number(amountEl.value || 0));
        const rem = Math.max(0, window._rpmCurrentDue - entered);
        remEl.textContent = 'Rs. ' + rem.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        remEl.style.color = rem > 0 ? '#E11D2E' : '#00A651';
    }

    function fillFullDueAmount() {
        const amountEl = document.getElementById('rpm-amount');
        amountEl.value = window._rpmCurrentDue > 0 ? window._rpmCurrentDue.toFixed(2) : '';
        updateRpmRemaining();
        amountEl.focus();
    }

    function closeReceivePaymentModal() {
        const modal = document.getElementById('receive-payment-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function toggleOtherReceiver() {
        const nameInput = document.getElementById('rpm-receiver-name');
        const userSelect = document.getElementById('rpm-receiver-user');
        const btn = document.getElementById('rpm-other-btn');

        if (nameInput.classList.contains('hidden')) {
            nameInput.classList.remove('hidden');
            userSelect.value = '';
            nameInput.focus();
            btn.textContent = 'Use System User';
        } else {
            nameInput.classList.add('hidden');
            nameInput.value = '';
            userSelect.value = '{{ auth()->id() }}';
            btn.textContent = '+ Custom Name';
        }
    }
</script>
