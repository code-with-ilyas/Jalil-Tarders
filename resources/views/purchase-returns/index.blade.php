<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Purchase Returns</h2>
                <p class="text-sm text-slate-500 mt-1">Supplier ko wapas kiya gaya maal — stock aur supplier due khud adjust hota hai</p>
            </div>
            <a href="{{ route('purchase-returns.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Purchase Return
            </a>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl space-y-4">

        {{-- Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Returns</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($totalReturnsAmount, 0) }}</div>
                <div class="text-xs text-slate-400 font-semibold">{{ $totalReturnsCount }} return(s)</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Today Returns</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($todayReturnsAmount, 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Supplier Due Effect</div>
                <div class="text-sm font-bold text-gray-600">Har return par supplier ka due khud kam ho jata hai</div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('purchase-returns.index') }}" class="bg-white p-4 rounded-2xl shadow-lg border border-slate-200">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Return #, Purchase #, Supplier..."
                           class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                </div>
                <div>
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Supplier</label>
                    <select name="supplier_id" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                </div>
                <div>
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                </div>
            </div>
            <div class="flex gap-2 mt-3">
                <button type="submit" class="bg-[#0A2540] hover:bg-[#123A62] text-white px-6 py-2.5 rounded-xl font-black text-sm transition">Filter</button>
                <a href="{{ route('purchase-returns.index') }}" class="px-6 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-sm transition">Reset</a>
            </div>
        </form>

        <div id="purchase-returns-table">
            @include('purchase-returns.partials.table', ['returns' => $returns])
        </div>
    </div>
</x-app-layout>
