<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Payment</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $payment->customer->name ?? '—' }} · Rs. {{ number_format($payment->amount, 2) }} · {{ $payment->created_at->format('d M, Y') }}</p>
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

                <div class="mb-4 bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-xl text-sm font-semibold">
                    Amount ya customer badalne par baqaya khud dobara calculate ho jayega — purani allocation reverse karke nayi lagayi jayegi.
                </div>

                <form method="POST" action="{{ route('payments.update', $payment) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    {{-- Customer --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Customer *</label>
                        <select name="customer_id" required
                                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                            @foreach($customers as $c)
                                @php $cDue = (float) ($c->sales_sum_due_amount ?? 0); @endphp
                                <option value="{{ $c->id }}" {{ (int) old('customer_id', $payment->customer_id) === (int) $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} @if($c->phone) ({{ $c->phone }}) @endif @if($cDue > 0) — Due: Rs. {{ number_format($cDue, 0) }} @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Amount --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Amount (Rs.) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $payment->amount) }}" required
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-black text-xl text-[#00A651]">
                    </div>

                    {{-- Date --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Payment Date</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', $payment->created_at->format('Y-m-d')) }}"
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                    </div>

                    {{-- Method --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Payment Method *</label>
                        <select name="payment_method" required
                                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                            @foreach(['cash' => 'Cash', 'bank' => 'Bank Transfer', 'easypaisa' => 'Easypaisa', 'jazzcash' => 'JazzCash', 'cheque' => 'Cheque'] as $value => $label)
                                <option value="{{ $value }}" {{ old('payment_method', $payment->payment_method) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Received By --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                            Received By
                            <span class="text-xs font-normal text-gray-400">(who collected this money)</span>
                        </label>

                        <select name="received_by_user_id"
                                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-bold text-sm text-gray-900">
                            <option value="">— Select system user —</option>
                            @foreach($receivers as $u)
                                <option value="{{ $u->id }}" {{ (int) old('received_by_user_id', $payment->received_by_user_id) === (int) $u->id ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>

                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-xs font-black text-[#0A2540] uppercase shrink-0">or</span>
                            <input type="text"
                                   name="received_by_name"
                                   value="{{ old('received_by_name', $payment->received_by_name) }}"
                                   placeholder="Type a name (helper / non-user)"
                                   class="flex-1 px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">
                        </div>
                    </div>

                    {{-- Reference --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Reference No (Optional)</label>
                        <input type="text" name="reference_no" value="{{ old('reference_no', $payment->reference_no) }}"
                               placeholder="e.g. TXN-12345"
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Notes (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Partial payment"
                                  class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white font-medium text-sm text-gray-900">{{ old('notes', $payment->notes) }}</textarea>
                    </div>

                    {{-- Submit --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-3 rounded-xl font-black transition-all duration-300 shadow-lg shadow-green-200">
                            Update Payment ✓
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
