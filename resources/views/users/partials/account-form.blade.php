@php
    $isEdit        = isset($user) && $user->exists;
    $currentRole   = old('role', $isEdit ? ($user->roles->first()?->name ?? '') : request('role', ''));
    $currentVehId  = old('vehicle_id', $isEdit ? ($user->vehicle?->id ?? '') : '');
    $selectedExtra = old('extra_permissions', $directPermissions ?? []);
@endphp

<div x-data="{
        selectedRole: @js($currentRole),
        roleMap: @js($rolePermissionsMap),
        showExtra: {{ !empty($selectedExtra) ? 'true' : 'false' }},
        get activeRolePerms() {
            return this.roleMap[this.selectedRole] || [];
        }
     }"
     class="space-y-5">

    {{-- Quick Staff Role Presets --}}
    <div>
        <div class="flex items-center justify-between mb-2">
            <label class="block text-sm font-bold text-[#0A2540]">Quick Role Select (Staff Type)</label>
            <a href="{{ route('roles.create') }}"
               class="text-xs font-black text-[#E11D2E] hover:underline">
                + Custom Role Banayein
            </a>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($roles as $role)
                <button type="button"
                        @click="selectedRole = @js($role->name)"
                        :class="selectedRole === @js($role->name)
                            ? 'bg-[#0A2540] text-white border-[#0A2540] shadow-md'
                            : 'bg-slate-50 text-[#0A2540] border-slate-200 hover:border-[#E11D2E] hover:bg-red-50'"
                        class="px-3.5 py-2 rounded-xl border-2 text-xs font-black transition-all">
                    {{ $role->name }}
                    <span class="opacity-70 font-bold ml-1">({{ $role->permissions->count() }})</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Name & Phone --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-2">Full Name</label>
            <input type="text" name="name" value="{{ old('name', $isEdit ? $user->name : '') }}" required
                   placeholder="e.g. Bilal Ahmed"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
        </div>
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-2">Phone / Mobile <span class="text-xs font-normal text-slate-400">(optional)</span></label>
            <input type="text" name="phone" value="{{ old('phone', $isEdit ? $user->phone : '') }}"
                   placeholder="e.g. 0300-1234567"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
        </div>
    </div>

    {{-- Email --}}
    <div>
        <label class="block text-sm font-bold text-[#0A2540] mb-2">Login Email</label>
        <input type="email" name="email" value="{{ old('email', $isEdit ? $user->email : '') }}" required
               placeholder="e.g. cashier@jaliltraders.com"
               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
    </div>

    {{-- Passwords --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-2">
                Password
                @if($isEdit)
                    <span class="text-xs font-normal text-slate-400">(leave blank to keep)</span>
                @endif
            </label>
            <input type="password" name="password" {{ $isEdit ? '' : 'required' }}
                   placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'Min 8 characters' }}"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
        </div>
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-2">Confirm Password</label>
            <input type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }}
                   placeholder="Repeat password"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
        </div>
    </div>

    {{-- Role Select + Live Permission Preview --}}
    <div>
        <label class="block text-sm font-bold text-[#0A2540] mb-2">Assigned Role</label>
        <select name="role" x-model="selectedRole" required
                class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold">
            <option value="">Select Role (Driver, Cashier, Salesman...)</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}">{{ $role->name }}</option>
            @endforeach
        </select>

        {{-- Live Permissions Preview --}}
        <div x-show="selectedRole !== ''" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200" style="display: none;">
            <div class="text-[11px] font-black uppercase tracking-wider text-[#0A2540] mb-2">
                <span x-text="selectedRole"></span> Role Access (<span x-text="activeRolePerms.length"></span> permissions):
            </div>
            <div class="flex flex-wrap gap-1.5" x-show="activeRolePerms.length > 0">
                <template x-for="perm in activeRolePerms" :key="perm">
                    <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-[11px] font-bold text-[#0A2540]" x-text="perm"></span>
                </template>
            </div>
            <div x-show="activeRolePerms.length === 0" class="text-xs text-slate-500">
                Is role me koi permission select nahi hai — Roles &amp; Permissions ya neeche Extra Permissions se set karein.
            </div>
        </div>
    </div>

    {{-- Driver Vehicle Assignment (only when Driver role is picked) --}}
    <div x-show="selectedRole === 'Driver'" class="p-4 rounded-xl bg-blue-50/70 border-2 border-blue-200 space-y-2" style="display: none;">
        <div class="flex items-center justify-between">
            <label class="block text-sm font-black text-[#0A2540]">Assign Vehicle to Driver</label>
            <span class="text-[11px] font-bold text-blue-700">Driver login ke liye vehicle zaroori hai</span>
        </div>
        <select name="vehicle_id"
                class="w-full px-4 py-3 rounded-xl border-2 border-blue-200 focus:border-[#0A2540] outline-none bg-white text-gray-900 font-bold">
            <option value="">— No Vehicle Assigned Yet —</option>
            @foreach($vehicles as $v)
                @php
                    $assignedOther = $v->driver && (!$isEdit || (int) $v->driver_id !== (int) $user->id);
                @endphp
                <option value="{{ $v->id }}" {{ (string) $currentVehId === (string) $v->id ? 'selected' : '' }}>
                    {{ $v->name }} ({{ $v->plate_number }})
                    @if($assignedOther)
                        — currently: {{ $v->driver->name }}
                    @elseif($isEdit && (int) $v->driver_id === (int) $user->id)
                        — Current Driver Vehicle
                    @else
                        — Available
                    @endif
                </option>
            @endforeach
        </select>
        @if($vehicles->isEmpty())
            <p class="text-xs text-amber-700 font-semibold">
                Koi active vehicle mojood nahi — pehle <a href="{{ route('vehicles.create') }}" class="underline font-black">Vehicles</a> me gaari add karein.
            </p>
        @endif
    </div>

    {{-- Multi-Branch --}}
    @if(isset($branches) && $branches->isNotEmpty())
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-2">Assigned Branch</label>
            <select name="branch_id"
                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ old('branch_id', $isEdit ? $user->branch_id : auth()->user()->branch_id) == $b->id ? 'selected' : '' }}>
                        {{ $b->name }}{{ $b->is_primary ? ' (Main)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    {{-- Optional Extra Direct Permissions --}}
    <div class="border border-slate-200 rounded-xl overflow-hidden">
        <button type="button"
                @click="showExtra = !showExtra"
                class="w-full px-4 py-3 bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left transition">
            <div>
                <span class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Extra Direct Permissions (Optional)</span>
                <p class="text-[11px] text-slate-500">Is user ko role ke ilawa koi extra screen/module allow karna ho to select karein</p>
            </div>
            <span class="text-xs font-black text-[#E11D2E]" x-text="showExtra ? 'Hide ▲' : 'Customize ▼'"></span>
        </button>

        <div x-show="showExtra" class="p-4 bg-white border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-2.5" style="display: none;">
            @foreach($permissions as $permission)
                <label class="flex items-center gap-2.5 px-3 py-2 rounded-lg border border-slate-200 hover:border-[#0A2540] cursor-pointer text-xs font-semibold text-slate-700">
                    <input type="checkbox"
                           name="extra_permissions[]"
                           value="{{ $permission->name }}"
                           {{ in_array($permission->name, $selectedExtra, true) ? 'checked' : '' }}
                           class="w-4 h-4 rounded accent-[#00A651]">
                    <span>{{ $permission->name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Active Status Toggle --}}
    <div>
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                   {{ old('is_active', $isEdit ? $user->is_active : true) ? 'checked' : '' }}
                   class="w-5 h-5 rounded border-2 border-slate-200 accent-[#00A651]">
            <span class="text-sm font-bold text-[#0A2540]">Account Active hai (user login kar sakta hai)</span>
        </label>
    </div>
</div>
