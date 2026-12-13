@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-xs sm:text-sm text-red-600 font-semibold space-y-1 mt-1.5 sm:mt-2']) }}>
        @foreach ((array) $messages as $message)
            <li class="flex items-center gap-1.5">
                <span class="text-red-500">⚠</span>
                {{ $message }}
            </li>
        @endforeach
    </ul>
@endif