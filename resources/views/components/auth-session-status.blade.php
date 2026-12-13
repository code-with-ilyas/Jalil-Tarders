@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-3 rounded-xl bg-green-50 border border-green-200 text-xs sm:text-sm text-green-800 font-semibold']) }}>
        ✅ {{ $status }}
    </div>
@endif