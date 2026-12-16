
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Expenses</h2>
                <p class="text-sm text-slate-500 mt-1">Manage and track your business expenses</p>
            </div>

            <a href="{{ route('expenses.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Expense
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Success Message --}}
        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">
                {{ session('success') }}
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Total Expenses</p>
                    <h3 class="text-2xl font-black text-[#0A2540] mt-2">
                        Rs. {{ number_format($totalExpenses, 2) }}
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">All recorded expenses</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#B80A1A]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-red-700">This Month</p>
                    <h3 class="text-2xl font-black text-[#E11D2E] mt-2">
                        Rs. {{ number_format($thisMonthExpenses, 2) }}
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Current month expenses</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#00A651]">Today</p>
                    <h3 class="text-2xl font-black text-[#00A651] mt-2">
                        Rs. {{ number_format($todayExpenses, 2) }}
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Today's expenses</p>
                </div>
            </div>

        </div>

        {{-- Expense Table --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">

            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="overflow-x-auto">
                <table class="w-full">

                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">S.No</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">Expense</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">Category</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">Amount</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">Date</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest text-white">Payment</th>
                            <th class="px-6 py-4 text-right text-[11px] font-black uppercase tracking-widest text-white">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @forelse($expenses as $expense)
                            <tr class="hover:bg-slate-50 transition-colors">

                                <td class="px-6 py-4 text-sm font-black text-[#0A2540]">
                                    {{ $expenses->firstItem() + $loop->index }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900">{{ $expense->title }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $expense->reference ?? 'No reference' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="bg-blue-50 text-[#0A2540] text-xs font-black px-3 py-1 rounded-full border border-slate-200">
                                        {{ $expense->category }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-sm font-black text-[#E11D2E] whitespace-nowrap">
                                    Rs. {{ number_format($expense->amount, 2) }}
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">
                                    {{ $expense->expense_date->format('d M Y') }}
                                </td>

                                <td class="px-6 py-4 text-sm font-bold text-gray-600 capitalize">
                                    {{ $expense->payment_method }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">

                                        {{-- View --}}
                                        <a href="{{ route('expenses.show', $expense) }}"
                                           class="group flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all"
                                           title="View Expense">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </a>

                                        {{-- Edit --}}
                                        <a href="{{ route('expenses.edit', $expense) }}"
                                           class="group flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all"
                                           title="Edit Expense">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>

                                        {{-- Delete --}}
                                        <form method="POST"
                                              action="{{ route('expenses.destroy', $expense) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this expense?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="group flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white transition-all"
                                                    title="Delete Expense">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                                        <span class="text-3xl">💰</span>
                                    </div>
                                    <div class="text-lg font-black text-gray-500">No expenses found</div>
                                    <p class="text-sm text-gray-400 mt-1">
                                        Click "Add Expense" to record your first expense
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($expenses->hasPages())
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                    {{ $expenses->links() }}
                </div>
            @endif

        </div>

    </div>
</x-app-layout>
