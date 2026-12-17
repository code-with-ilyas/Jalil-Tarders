<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Product</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $product->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('products.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="product-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Product
                </button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-4xl mx-auto">
            <div class="bg-white overflow-visible shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-[#0A2540] rounded-t-2xl"></div>

                <div class="p-6 sm:p-8">

                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="product-form" method="POST" action="{{ route('products.update', $product) }}" class="space-y-5"
                          onsubmit="if(!this.unit.value || !this.wholesale_unit.value){ alert('Please search and select both Retail and Wholesale units.'); return false; }">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_base_updated_at" value="{{ $product->updated_at?->toIso8601String() }}">

                        {{-- Row 1: Name + SKU --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Product Name *</label>
                                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                                       placeholder="e.g. Coca Cola 1.5L"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">SKU / Barcode</label>
                                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                                       placeholder="e.g. CC-1.5L-001"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                        </div>

                        {{-- Row 2: Units (Searchable) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            @include('products.partials.unit-select', [
                                'field'       => 'unit',
                                'label'       => 'Retail Unit *',
                                'units'       => $retailUnits,
                                'selected'    => old('unit', $product->unit),
                                'placeholder' => 'Search retail unit...',
                            ])
                            @include('products.partials.unit-select', [
                                'field'       => 'wholesale_unit',
                                'label'       => 'Wholesale Unit *',
                                'units'       => $wholesaleUnits,
                                'selected'    => old('wholesale_unit', $product->wholesale_unit),
                                'placeholder' => 'Search wholesale unit...',
                            ])
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Unit Size (e.g. 50kg per bag)</label>
                                <input type="number" step="0.01" name="unit_size" value="{{ old('unit_size', $product->unit_size) }}"
                                       placeholder="e.g. 50"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                        </div>

                        {{-- Row 3: Category (Searchable) --}}
                        @include('products.partials.category-select', [
                            'categories' => $categories,
                            'selected'   => old('category', $product->category),
                        ])

                        {{-- Pricing Section --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-xl border-2 border-slate-200">
                            <div>
                                <label class="block text-sm font-bold text-amber-600 mb-1.5 flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-amber-500 rounded-full"></span>
                                    Cost Price (Khareed Qeemat)
                                </label>
                                <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}"
                                       placeholder="e.g. 100"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-amber-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
                                <p class="text-[10px] text-slate-400 font-semibold mt-1">Profit asal cost par nikalne ke liye</p>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#00A651] mb-1.5 flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-[#00A651] rounded-full"></span>
                                    Retail Price (Rs.) *
                                </label>
                                <input type="number" step="0.01" name="retail_price" value="{{ old('retail_price', $product->retailPrice()) }}" required
                                       placeholder="e.g. 150"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-green-200 focus:border-[#00A651] focus:ring-4 focus:ring-green-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5 flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-[#0A2540] rounded-full"></span>
                                    Wholesale Price (Rs.) *
                                </label>
                                <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $product->wholesalePrice()) }}" required
                                       placeholder="e.g. 130"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
                            </div>
                        </div>

                        {{-- Active Toggle --}}
                        <div class="flex items-center gap-3 pt-1">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   {{ $product->is_active ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-2 border-slate-200 text-[#E11D2E] focus:ring-red-200 focus:ring-2">
                            <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer select-none">
                                Active product
                            </label>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
