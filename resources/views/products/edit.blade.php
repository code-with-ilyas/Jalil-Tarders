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
        <div class="w-full max-w-6xl mx-auto">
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
                        <input type="hidden" name="_base_updated_at" value="{{ $product->
                        @include('products.partials.easy-form-fields', ['product' => $product])
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
