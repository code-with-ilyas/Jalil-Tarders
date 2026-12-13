<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('users.index') }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Naya Account Assign Karein</h2>
                <p class="text-sm text-slate-500 mt-1">Driver, Cashier, Salesman, Shopkeeper ya custom role account banayein</p>
            </div>
        </div>
    </x-slot>

    <div class="w-full max-w-3xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-6 sm:p-8">
                @if($errors->any())
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                        <ul class="list-disc list-inside text-sm font-semibold space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('users.store') }}" class="space-y-6">
                    @csrf

                    @include('users.partials.account-form')

                    <div class="flex items-center gap-3 pt-4 border-t border-slate-100">
                        <button type="submit"
                                class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-3.5 rounded-xl font-black transition-all duration-300 shadow-lg shadow-green-200 hover:-translate-y-0.5">
                            Create &amp; Assign Account
                        </button>
                        <a href="{{ route('users.index') }}"
                           class="px-6 py-3.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
