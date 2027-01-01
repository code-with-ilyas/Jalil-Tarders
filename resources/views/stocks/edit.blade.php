<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Stock</h2>
                <p class="text-sm text-slate-500 mt-1">Update stock quantity</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stocks.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="stock-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Stock
                </button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-2xl mx-auto">
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-[#0A2540]"></div>

                <div class="p-6 sm:p-8">
                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="stock-form" method="POST" action="{{ route('stocks.update', $stock) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        {{-- Read-only info section --}}
                        <div class="bg-slate-50 p-4 rounded-xl border-2 border-slate-200 space-y-3">

                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Location</label>
                                <div class="text-sm font-bold text-[#0A2540]">
                                    {{ $stock->location->name }}
                                    <span class="text-xs text-[#E11D2E] font-semibold">({{ ucfirst($stock->location->type) }})</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Product</label>
                                <div class="text-sm font-bold text-[#0A2540]">
                                    {{ $stock->product->name }}
                                    <span class="text-xs text-slate-500 font-semibold">({{ $stock->product->displayUnit() }})</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Current Quantity</label>
                                <div class="text-lg font-black text-[#00A651] tabular-nums">
                                    {{ number_format($stock->quantity, 2) }}
                                </div>
                            </div>

                        </div>

                        {{-- New Quantity --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">New Quantity *</label>
                            <input type="number" step="0.01" name="quantity" value="{{ old('quantity', $stock->quantity) }}" required
                                   placeholder="e.g. 150"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Notes (Optional)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}"
                                   placeholder="e.g. Manual adjustment reason"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
