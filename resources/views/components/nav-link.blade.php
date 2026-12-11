@props(['active'])

@php
$classes = ($active ?? false)
            ? 'sk-pill border-[#1D1A4A] bg-[#F4F3FC]'
            : 'sk-pill';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
