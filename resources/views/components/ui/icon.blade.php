@props(['name', 'class' => 'h-6 w-6'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('route')
            <path d="M4 18c2.4 0 3.4-3.8 5.8-3.8 2.3 0 3.4 3.2 5.8 3.2 2 0 3.2-1 4.4-1" />
            <path d="M4 7h8.5a3 3 0 0 1 0 6H9.5" />
            <circle cx="4" cy="18" r="1.5" fill="currentColor" stroke="none" />
            <circle cx="4" cy="7" r="1.5" fill="currentColor" stroke="none" />
        @break

        @case('surface')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M3 12h18M9 5v7M15 12v7" />
        @break

        @case('mobility')
            <circle cx="12" cy="4.5" r="2" />
            <path d="M11.5 7.5v5h4.8l2 4.8" />
            <circle cx="9.5" cy="17" r="3.5" />
        @break

        @case('crossing')
            <path d="M3 18h18M5 14h4M10 14h4M16 14h3M4 10h3M9 10h4M15 10h5" />
        @break

        @case('ramp')
            <path d="M4 19h16L4 8v11Z" />
            <path d="M8 15h5" />
        @break

        @case('map')
            <path d="M4 6.5 9 4l6 2.5L20 4v13.5L15 20l-6-2.5L4 20V6.5Z" />
            <path d="M9 4v13.5M15 6.5V20" />
        @break

        @case('zoom-in')
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m15.5 15.5 4.5 4.5M10.5 7.5v6M7.5 10.5h6" />
        @break

        @case('zoom-out')
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m15.5 15.5 4.5 4.5M7.5 10.5h6" />
        @break

        @case('reset')
            <path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
        @break

        @case('locate')
            <circle cx="12" cy="12" r="5" />
            <path d="M12 2v4M12 18v4M2 12h4M18 12h4" />
            <circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none" />
        @break
    @endswitch
</svg>
