@props(['href', 'variant' => 'primary'])

@php
    $variants = [
        'primary' => 'bg-forest text-cream hover:bg-forest-deep active:bg-forest-deep',
        'secondary' => 'border-2 border-forest/25 text-forest hover:border-forest hover:bg-moss active:bg-moss',
        'light' => 'bg-cream text-forest hover:bg-paper active:bg-paper focus-visible:outline-focus-light',
    ];

    $variantClasses = $variants[$variant] ?? $variants['primary'];
    $baseClasses = 'inline-flex min-h-12 items-center justify-center rounded-lg px-5 py-3 text-center text-base font-bold leading-tight transition-colors';
@endphp

<a href="{{ $href }}" {{ $attributes->class([$baseClasses, $variantClasses]) }}>{{ $slot }}</a>
