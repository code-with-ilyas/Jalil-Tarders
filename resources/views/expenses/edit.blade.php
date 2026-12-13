<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Expense</h2>
                <p class="text-sm text-slate-500 mt-1">Update the expense details below.</p>
            </div>

            <a href="{{ route('expenses.index') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] font-bold text-sm hover:bg-gray-50 transition">
                Back to Expenses
            </a>
        </div>
    </x-slot>

    <div class="w-full max-w-3xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">

            <div class="bg-[#0A2540] border-b-2 border-[#E11D2E] px-6 py-4">
                <h3 class="text-white font-black text-sm uppercase tracking-widest">
                    Expense Information
                </h3>
            </div>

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

                <form action="{{ route('expenses.update', $expense->id) }}"
                      method="POST">
                    @csrf
                    @method('PUT')

                    @include('expenses._form')

                    <div class="flex flex-col sm:flex-row justify-end gap-3 mt-8 pt-5 border-t border-slate-200">
                        <a href="{{ route('expenses.index') }}"
                           class="px-6 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] font-bold text-sm text-center hover:bg-gray-50 transition">
                            Cancel
                        </a>

                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-sm shadow-lg shadow-green-200 transition">
                            Update Expense
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
