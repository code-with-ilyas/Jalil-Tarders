<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $expense->title }}</h2>
                <p class="text-sm text-slate-500">{{ $expense->category_label }} • {{ $expense->expense_date->format('d M, Y') }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('expenses.edit', $expense) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                <a href="{{ route('expenses.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Amount --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
            <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Expense Amount</div>
            <div class="text-3xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($expense->amount, 0) }}</div>
        </div>

        {{-- Expense Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Title</span><div class="font-black text-[#0A2540]">{{ $expense->title }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Category</span><div class="font-black text-gray-900">{{ $expense->category_label }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Date</span><div class="font-black text-gray-900">{{ $expense->expense_date->format('d M, Y') }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Payment Method</span><div class="font-black text-gray-900">{{ ucfirst($expense->payment_method ?? '—') }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Reference</span><div class="font-black text-gray-900">{{ $expense->reference ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Added By</span><div class="font-black text-gray-900">{{ $expense->creator->name ?? '—' }}</div></div>
            @if($expense->notes)
                <div class="sm:col-span-2"><span class="text-[10px] font-black text-slate-500 uppercase">Notes</span><div class="font-semibold text-gray-700">{{ $expense->notes }}</div></div>
            @endif
        </div>
    </div>
</x-app-layout>
