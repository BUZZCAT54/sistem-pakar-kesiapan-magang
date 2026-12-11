<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-full border-[1.5px] border-[#B81D68] bg-[#D6287C] font-bold text-xs text-[#FFFFFF] hover:bg-[#B81D68] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1D1A4A] focus-visible:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
