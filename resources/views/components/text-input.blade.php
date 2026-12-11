@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[44px] border-[1.5px] border-[#DCDAF0] rounded-[12px] bg-[#FFFFFF] text-sm text-[#1D1A4A] focus:border-[#1D1A4A] focus:ring-2 focus:ring-[#8F8DF7]/40']) }}>
