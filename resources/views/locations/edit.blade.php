<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Location</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $location->name }} details</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('locations.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="location-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Location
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

                    <form id="location-form" method="POST" action="{{ route('locations.update', $location) }}" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_base_updated_at" value="{{ $location->updated_at?->toIso8601String() }}">

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Location Name *</label>
                            <input type="text" name="name" value="{{ old('name', $location->name) }}" required
                                   placeholder="e.g. Main Warehouse - Lahore"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Type *</label>
                            <select name="type" required
                                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                                <option value="warehouse" {{ $location->type == 'warehouse' ? 'selected' : '' }}>🏢 Warehouse</option>
                                <option value="vehicle" {{ $location->type == 'vehicle' ? 'selected' : '' }}>🚚 Vehicle</option>
                                <option value="shop" {{ $location->type == 'shop' ? 'selected' : '' }}>🏪 Shop</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Link to Warehouse (Optional)</label>
                            <select name="warehouse_id"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                                <option value="">None</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ $location->warehouse_id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Active Toggle --}}
                        <div class="flex items-center gap-3 pt-1">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   {{ $location->is_active ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-2 border-slate-200 text-[#E11D2E] focus:ring-red-200 focus:ring-2">
                            <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer select-none">
                                Active location
                            </label>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
