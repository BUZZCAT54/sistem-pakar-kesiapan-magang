@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-[12px] border-[1.5px] border-[#5A4FD8] bg-[#F4F3FC] px-3.5 py-2.5 text-xs font-semibold text-[#1D1A4A]']) }}>
        {{ $status }}
    </div>
@endif
