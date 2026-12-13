@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs sm:text-sm font-bold text-[#0A2540] mb-1.5 sm:mb-2']) }}>
    {{ $value ?? $slot }}
</label>