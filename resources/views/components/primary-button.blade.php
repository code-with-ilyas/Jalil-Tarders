<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black py-3 sm:py-4 rounded-xl transition-all duration-300 shadow-lg shadow-red-200 hover:-translate-y-0.5 text-sm sm:text-base tracking-wide']) }}>
    {{ $slot }}
</button>