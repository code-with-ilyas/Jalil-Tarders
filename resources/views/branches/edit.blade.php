<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Branch: {{ $branch->name }}</h2>
                <p class="text-sm text-slate-500 mt-1">Update branch details and enabled modules</p>
            </div>
            <a href="{{ route('branches.index') }}" class="px-4 py-2 rounded-xl bg-[#0A2540] text-white font-bold text-sm">← Back</a>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <form method="POST" action="{{ route('branches.update', $branch) }}" class="max-w-3xl bg-white rounded-2xl border border-slate-200 shadow-lg p-6 space-y-5">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Branch Name *</label>
                    <input type="text" name="name" value="{{ old('name', $branch->name) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Branch Code</label>
                    <input type="text" name="code" value="{{ old('code', $branch->code) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Address</label>
                    <input type="text" name="address" value="{{ old('address', $branch->address) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                </div>
            </div>

            <div>
                <input type="hidden" name="modules_submitted" value="1">
                <label class="block text-xs font-black uppercase text-[#0A2540] mb-2">Branch Enabled Modules</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($availableModules as $modKey => $modInfo)
                        @if($tenant->hasModule($modKey))
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-[#0A2540]">
                                <input type="checkbox" name="enabled_modules[]" value="{{ $modKey }}"
                                       {{ $branch->hasModule($modKey) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-[#00A651]">
                                <span>{{ $modInfo['label'] }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            @if(!$branch->is_primary)
                <label class="inline-flex items-center gap-2 text-sm font-bold text-[#0A2540]">
                    <input type="checkbox" name="is_active" value="1" {{ $branch->is_active ? 'checked' : '' }} class="rounded border-slate-300 text-[#00A651]">
                    Branch Active
                </label>
            @endif

            <div class="flex justify-end pt-3 border-t border-slate-100">
                <button type="submit" class="bg-[#0A2540] hover:bg-[#123A62] text-white px-6 py-2.5 rounded-xl font-black text-sm">
                    Update Branch
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
