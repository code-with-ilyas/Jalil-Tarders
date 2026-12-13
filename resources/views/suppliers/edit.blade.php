<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('suppliers.show', $supplier) }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Edit Supplier</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $supplier->name }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        @if($errors->any())
            <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                <ul class="list-disc list-inside text-sm font-semibold space-y-1">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Name *</label>
                            <input type="text" name="name" value="{{ old('name', $supplier->name) }}" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Company</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $supplier->company_name) }}" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Address</label>
                            <textarea name="address" rows="2" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">{{ old('address', $supplier->address) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Notes</label>
                            <textarea name="notes" rows="2" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">{{ old('notes', $supplier->notes) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $supplier->is_active) ? 'checked' : '' }} class="w-4 h-4 rounded border-2 border-slate-200 accent-[#00A651]">
                                <span class="text-sm font-bold text-gray-700">Active</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white py-4 rounded-xl font-black shadow-lg shadow-green-200 transition">Update Supplier</button>
                <a href="{{ route('suppliers.show', $supplier) }}" class="px-6 py-4 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold bg-white transition">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>