<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Add Expense</h2>
                <p class="text-sm text-slate-500 mt-1">Record a new business expense</p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('expenses.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>

                <button type="submit" form="expense-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black shadow-lg shadow-green-200 text-sm transition">
                    Save Expense
                </button>
            </div>
        </div>
    </x-slot>

    <div class="w-full max-w-3xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white shadow-lg rounded-2xl border border-slate-200 overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-6 sm:p-8">

                @if($errors->any())
                    <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg text-sm">
                        <ul class="list-disc list-inside font-semibold">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="expense-form" method="POST"
                      action="{{ route('expenses.store') }}">
                    @include('expenses._form')
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
