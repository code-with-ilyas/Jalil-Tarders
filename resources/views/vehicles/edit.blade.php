<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Vehicle</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $vehicle->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('vehicles.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="vehicle-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Vehicle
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

                    <form id="vehicle-form" method="POST" action="{{ route('vehicles.update', $vehicle) }}" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_base_updated_at" value="{{ $vehicle->updated_at?->toIso8601String() }}">

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Vehicle Name *</label>
                            <input type="text" name="name" value="{{ old('name', $vehicle->name) }}" required
                                   placeholder="e.g. Suzuki Carry"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Plate Number *</label>
                            <input type="text" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required
                                   placeholder="e.g. LEA-1234"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>

                        {{-- Driver Account Select --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Driver Account (Login)</label>
                            <select name="driver_id"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                                <option value="">No Driver Assigned</option>
                                @foreach($drivers as $driver)
                                    <option value="{{ $driver->id }}" {{ old('driver_id', $vehicle->driver_id) == $driver->id ? 'selected' : '' }}>
                                        {{ $driver->name }} ({{ $driver->email }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-400 mt-1">Current: {{ $vehicle->driver->name ?? 'No driver assigned' }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Driver Name (Manual)</label>
                                <input type="text" name="driver_name" value="{{ old('driver_name', $vehicle->driver_name) }}"
                                       placeholder="e.g. Ali Ahmed"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Driver Phone</label>
                                <input type="text" name="driver_phone" value="{{ old('driver_phone', $vehicle->driver_phone) }}"
                                       placeholder="e.g. +92 300 1234567"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                        </div>

                        {{-- Active Toggle --}}
                        <div class="flex items-center gap-3 pt-1">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   {{ old('is_active', $vehicle->is_active) ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-2 border-slate-200 text-[#E11D2E] focus:ring-red-200 focus:ring-2">
                            <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer select-none">
                                Active vehicle
                            </label>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
