<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Customer</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $customer->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('customers.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="customer-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Update Customer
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

                    <form id="customer-form" method="POST" action="{{ route('customers.update', $customer) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Customer Name *</label>
                            <input type="text" name="name" value="{{ old('name', $customer->name) }}" required
                                   placeholder="e.g. Ahmed Khan"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Customer Type *</label>
                                <select name="type" required
                                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                                    <option value="retail" {{ $customer->type == 'retail' ? 'selected' : '' }}>Retail</option>
                                    <option value="wholesale" {{ $customer->type == 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                                    <option value="shop" {{ $customer->type == 'shop' ? 'selected' : '' }}>Shop</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">WhatsApp Number</label>
                                <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"
                                       placeholder="e.g. 923001234567"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                                <p class="text-xs text-slate-500 mt-1">Country code ke saath likhein (bina + ke)</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Email</label>
                            <input type="email" name="email" value="{{ old('email', $customer->email) }}"
                                   placeholder="e.g. customer@example.com"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Address</label>
                            <textarea name="address" rows="2" placeholder="e.g. 123 Main Street, Lahore"
                                      class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">{{ old('address', $customer->address) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Area (for Shops)</label>
                            <input type="text" name="area" value="{{ old('area', $customer->area) }}"
                                   placeholder="e.g. Model Town"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>

                        <div class="flex items-center gap-3 pt-1">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                   {{ $customer->is_active ? 'checked' : '' }}
                                   class="w-5 h-5 rounded border-2 border-slate-200 text-[#E11D2E] focus:ring-red-200 focus:ring-2">
                            <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer select-none">
                                Active customer
                            </label>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
