@props(['class' => 'h-10 w-10'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 40 40" width="40" height="40" fill="none" aria-hidden="true" focusable="false">
    <rect width="40" height="40" rx="11" fill="#123C35" />
    <path d="M11 28V16.5C11 13.46 13.46 11 16.5 11H22.5C27.2 11 30 13.7 30 17.6C30 21.2 27.5 23.8 23 23.8H14.8" stroke="#F6F1E5" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />
    <path d="M21.5 23.8L30 29" stroke="#F6F1E5" stroke-width="3.2" stroke-linecap="round" />
    <circle cx="11" cy="28" r="2.4" fill="#A63A20" />
</svg>
