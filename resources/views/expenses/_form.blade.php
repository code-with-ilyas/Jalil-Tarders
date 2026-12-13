
@csrf

<div class="space-y-4">

    {{-- Title and Category --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Expense Title *
            </label>
            <input type="text" name="title"
                   value="{{ old('title', $expense->title ?? '') }}"
                   required placeholder="e.g. Electricity Bill"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Category *
            </label>
            <select name="category" required
                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                @foreach(['Rent', 'Utilities', 'Salary', 'Transport', 'Food', 'Maintenance', 'Marketing', 'Other'] as $category)
                    <option value="{{ $category }}"
                        {{ old('category', $expense->category ?? '') == $category ? 'selected' : '' }}>
                        {{ $category }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Amount and Date --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Amount (PKR) *
            </label>
            <input type="number" name="amount" step="0.01" min="0.01"
                   value="{{ old('amount', $expense->amount ?? '') }}"
                   required placeholder="e.g. 5000"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Expense Date *
            </label>
            <input type="date" name="expense_date"
                   value="{{ old('expense_date', isset($expense) ? $expense->expense_date->format('Y-m-d') : date('Y-m-d')) }}"
                   required
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
        </div>
    </div>

    {{-- Payment and Reference --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Payment Method *
            </label>
            <select name="payment_method" required
                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                @foreach(['cash' => 'Cash', 'bank' => 'Bank Transfer', 'card' => 'Card', 'online' => 'Online'] as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('payment_method', $expense->payment_method ?? 'cash') == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
                Reference Number
            </label>
            <input type="text" name="reference"
                   value="{{ old('reference', $expense->reference ?? '') }}"
                   placeholder="Optional reference"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
        </div>
    </div>

    {{-- Notes --}}
    <div>
        <label class="block text-sm font-bold text-[#0A2540] mb-1.5">
            Notes
        </label>
        <textarea name="notes" rows="3"
                  placeholder="Additional expense details..."
                  class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">{{ old('notes', $expense->notes ?? '') }}</textarea>
    </div>

</div>
