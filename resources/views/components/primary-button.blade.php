<button {{ $attributes->merge(['type' => 'submit', 'class' => 'sk-pill sk-pill--primary']) }}>
    {{ $slot }}
</button>
