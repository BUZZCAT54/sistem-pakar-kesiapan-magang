@props(['messages'])

@if ($messages)
    <ul role="alert" {{ $attributes->merge(['class' => 'text-xs font-medium text-[#B81D68] space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
