@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1.5 bg-[#FFFFFF]'])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48' => 'w-52',
    default => $width,
};
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 mt-2 {{ $width }} rounded-[16px] {{ $alignmentClasses }}"
            style="display: none; box-shadow: 0 10px 24px rgba(29, 26, 74, 0.08), 0 0 0 1px #DCDAF0;"
            @click="open = false">
        <div class="rounded-[16px] border-[1.5px] border-[#DCDAF0] overflow-hidden {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
