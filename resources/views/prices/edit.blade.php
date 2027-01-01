<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Update Price</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $product->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('prices.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="price-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Prices
                </button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-xl mx-auto">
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

                    <form id="price-form" method="POST" action="{{ route('prices.update', $product) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="bg-slate-50 p-5 rounded-xl border-2 border-slate-200 space-y-5">

                            @if($product->hasRetail())
                            {{-- Retail Price --}}
                            <div>
                                <label class="block text-sm font-bold text-[#00A651] mb-2 flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-[#00A651] rounded-full"></span>
                                    Retail Price (Rs.) *
                                </label>
                                <input type="number" step="0.01" name="retail_price" value="{{ old('retail_price', $product->hasRetail() ? $product->retailPrice() : '') }}"
                                       placeholder="e.g. 150"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-green-200 focus:border-[#00A651] focus:ring-4 focus:ring-green-200 outline-none transition bg-white text-gray-900 font-black text-lg">
                                <p class="text-xs text-slate-500 mt-1.5">Current: Rs. {{ number_format($product->retailPrice(), 2) }}</p>
                            </div>

                            @endif
                            @if($product->hasWholesale())
                            {{-- Wholesale Price --}}
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-2 flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-[#0A2540] rounded-full"></span>
                                    Wholesale Price (Rs.) *
                                </label>
                                <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $product->hasWholesale() ? $product->wholesalePrice() : '') }}"
                                       placeholder="e.g. 130"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-white text-gray-900 font-black text-lg">
                                <p class="text-xs text-slate-500 mt-1.5">Current: Rs. {{ number_format($product->wholesalePrice(), 2) }}</p>
                            </div>
                            @endif

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
