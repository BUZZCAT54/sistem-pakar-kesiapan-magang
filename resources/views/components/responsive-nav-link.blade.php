@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex items-center w-full min-h-[44px] px-4 py-2 rounded-full border-[1.5px] border-[#1D1A4A] bg-[#F4F3FC] text-start text-sm font-bold text-[#1D1A4A] transition duration-150 ease-in-out'
            : 'flex items-center w-full min-h-[44px] px-4 py-2 rounded-full border-[1.5px] border-[#DCDAF0] text-start text-sm font-semibold text-[#1D1A4A] hover:border-[#1D1A4A] hover:bg-[#F4F3FC] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
