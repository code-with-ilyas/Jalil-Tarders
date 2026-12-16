<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Customer Statements</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $customer->name }}{{ $customer->phone ? ' · ' . $customer->phone : '' }} · Mojooda Baqaya: <span class="font-black text-[#E11D2E]">Rs. {{ number_format($currentDue, 2) }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customers.ledger', $customer) }}"
                   class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-xl font-black text-sm transition">
                    Ledger
                </a>
                <a href="{{ route('customers.show', $customer) }}"
                   class="px-4 py-2 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-sm transition">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm shadow-sm">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside font-semibold space-y-0.5">
                    @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{-- Generate Form --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="p-5 sm:p-6">
                <h3 class="font-black text-[#0A2540] mb-1">Nayi Statement Banayein</h3>
                <p class="text-xs text-slate-500 mb-4">Period chunein — opening baqaya, sales, payments, returns aur closing baqaya khud calculate hoga.</p>
                <form method="POST" action="{{ route('customers.statements.store', $customer) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">From</label>
                        <input type="date" name="period_from" required value="{{ old('period_from', now()->startOfMonth()->format('Y-m-d')) }}"
                               class="mt-1 block px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">To</label>
                        <input type="date" name="period_to" required value="{{ old('period_to', now()->format('Y-m-d')) }}"
                               class="mt-1 block px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                    </div>
                    <button type="submit" class="px-6 py-2.5 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-xl font-black text-sm transition shadow-md">
                        Statement Generate Karein
                    </button>
                </form>
            </div>
        </div>

        {{-- Statements List --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50">
                <h3 class="font-black text-[#0A2540]">Pichli Statements ({{ $statements->total() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Period</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Opening</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Sales</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Payments</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Returns</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Closing Baqaya</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Generated</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($statements as $statement)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-bold text-sm text-[#0A2540] whitespace-nowrap">
                                    {{ $statement->period_from?->format('d M Y') }} – {{ $statement->period_to?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm tabular-nums">Rs. {{ number_format($statement->opening_balance, 2) }}</td>
                                <td class="px-4 py-3 text-right text-sm tabular-nums">Rs. {{ number_format($statement->total_sales, 2) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($statement->total_payments, 2) }}</td>
                                <td class="px-4 py-3 text-right text-sm tabular-nums">Rs. {{ number_format($statement->total_returns, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($statement->closing_balance, 2) }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ $statement->created_at->format('d M, Y') }}
                                    @if($statement->generatedBy)<div class="text-gray-400">{{ $statement->generatedBy->name }}</div>@endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('customer-statements.show', $statement) }}"
                                           class="bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">View</a>
                                        <a href="{{ route('customer-statements.pdf', $statement) }}"
                                           class="bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">PDF</a>
                                        <a href="{{ route('customer-statements.print', $statement) }}" target="_blank"
                                           class="bg-green-50 text-[#00A651] border border-green-200 hover:bg-[#00A651] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">Print</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <div class="text-lg font-black text-gray-500">Abhi tak koi statement nahi bani</div>
                                    <p class="text-sm text-gray-400 mt-1">Upar se period chun kar pehli statement banayein.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($statements->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                    {{ $statements->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
