<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Order Edit — {{ $shopOrder->order_no }}</h2>
            <p class="text-sm text-slate-500 mt-1">Quantity, price ya items badlein — total khud dobara ban jayega. Sale banne ke baad edit band ho jata hai.</p>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">
                <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @include('shop-orders.partials.form')
    </div>
</x-app-layout>
