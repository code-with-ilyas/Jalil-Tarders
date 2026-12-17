<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Unit</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $unit->name }} ({{ $unit->code }})</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('units.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="unit-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Unit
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

                    <form id="unit-form" method="POST" action="{{ route('units.update', $unit) }}" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_base_updated_at" value="{{ $unit->updated_at?->toIso8601String() }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Unit Display Name *</label>
                                <input type="text" name="name" value="{{ old('name', $unit->name) }}" required
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Short Code *</label>
                                <input type="text" name="code" value="{{ old('code', $unit->code) }}" required
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-mono font-bold text-sm">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-2">Show In Product Dropdown For *</label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="cursor-pointer border-2 rounded-xl p-3.5 flex items-center gap-2.5 bg-slate-50 hover:bg-white border-slate-200">
                                    <input type="radio" name="applies_to" value="both" {{ old('applies_to', $unit->applies_to) === 'both' ? 'checked' : '' }} class="text-[#E11D2E] focus:ring-[#E11D2E]">
                                    <div>
                                        <div class="text-sm font-black text-[#0A2540]">Both</div>
                                        <div class="text-[11px] text-slate-500">Retail &amp; Wholesale</div>
                                    </div>
                                </label>
                                <label class="cursor-pointer border-2 rounded-xl p-3.5 flex items-center gap-2.5 bg-slate-50 hover:bg-white border-slate-200">
                                    <input type="radio" name="applies_to" value="retail" {{ old('applies_to', $unit->applies_to) === 'retail' ? 'checked' : '' }} class="text-[#00A651] focus:ring-[#00A651]">
                                    <div>
                                        <div class="text-sm font-black text-[#00A651]">Retail Only</div>
                                        <div class="text-[11px] text-slate-500">Retail Unit dropdown</div>
                                    </div>
                                </label>
                                <label class="cursor-pointer border-2 rounded-xl p-3.5 flex items-center gap-2.5 bg-slate-50 hover:bg-white border-slate-200">
                                    <input type="radio" name="applies_to" value="wholesale" {{ old('applies_to', $unit->applies_to) === 'wholesale' ? 'checked' : '' }} class="text-[#0A2540] focus:ring-[#0A2540]">
                                    <div>
                                        <div class="text-sm font-black text-[#0A2540]">Wholesale Only</div>
                                        <div class="text-[11px] text-slate-500">Wholesale dropdown</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 pt-1">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   {{ $unit->is_active ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-2 border-slate-200 text-[#00A651] focus:ring-green-200 focus:ring-2">
                            <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer">Active unit</label>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
