@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-sm text-[#1D1A4A]']) }}>
    {{ $value ?? $slot }}
</label>
