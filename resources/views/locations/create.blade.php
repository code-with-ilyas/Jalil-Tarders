<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Add Main Warehouse</h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('locations.index') }}" class="px-5 py-2.5 rounded-xl border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 font-black transition text-sm bg-white">Cancel</a>
                <button type="submit" form="location-form" class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 text-sm">Save</button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-2xl mx-auto">
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="bg-[#0A2540] px-6 py-5">
                    <h3 class="font-black text-xl text-white">Main Warehouse</h3>
                </div>
                <div class="p-6 sm:p-8">
                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        </div>
                    @endif
                    <form id="location-form" method="POST" action="{{ route('locations.store') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Location Name *</label>
                            <input type="text" name="name" value="{{ old('name', $mainLocation->name ?? 'Main Warehouse') }}" required
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#00A651] focus:ring-4 focus:ring-green-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                        </div>
                        <input type="hidden" name="type" value="warehouse">
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
