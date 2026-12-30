@php
    $isMapPage = request()->routeIs('map.index');
@endphp

<header class="border-b border-line bg-paper" data-site-header>
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-5 py-4 sm:px-8 lg:py-5">
        <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-3 rounded-lg text-forest" aria-label="RuteRamah, kembali ke beranda">
            <x-brand-mark class="h-10 w-10" />
            <span class="font-display text-2xl font-semibold tracking-[-0.02em]">RuteRamah</span>
        </a>

        <nav class="hidden items-center gap-7 lg:flex" aria-label="Navigasi utama">
            <a href="{{ url('/') }}#untuk-siapa" class="inline-flex min-h-11 items-center text-sm font-bold text-forest underline-offset-4 transition-colors hover:text-clay hover:underline">Untuk siapa</a>
            <a href="{{ url('/') }}#fitur" class="inline-flex min-h-11 items-center text-sm font-bold text-forest underline-offset-4 transition-colors hover:text-clay hover:underline">Fitur</a>
            <a href="{{ url('/') }}#prinsip" class="inline-flex min-h-11 items-center text-sm font-bold text-forest underline-offset-4 transition-colors hover:text-clay hover:underline">Prinsip data</a>
            <x-ui.button-link href="{{ url('/peta') }}" :aria-current="$isMapPage ? 'page' : null">Buka halaman peta</x-ui.button-link>
        </nav>

        <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-forest/20 text-forest transition-colors hover:bg-moss active:bg-moss lg:hidden"
            aria-expanded="false"
            aria-controls="mobile-navigation"
            aria-label="Buka menu navigasi"
            data-nav-toggle
        >
            <svg data-nav-icon-open class="h-5 w-5" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
            <svg data-nav-icon-close class="hidden h-5 w-5" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                <path d="m6 6 12 12M18 6 6 18" />
            </svg>
        </button>
    </div>

    <div id="mobile-navigation" class="border-t border-line bg-paper lg:hidden" data-nav-panel hidden>
        <nav class="mx-auto flex max-w-6xl flex-col gap-1 px-5 py-4 sm:px-8" aria-label="Navigasi mobile">
            <a href="{{ url('/') }}#untuk-siapa" class="flex min-h-11 items-center rounded-lg px-2 text-base font-bold text-forest transition-colors hover:bg-moss">Untuk siapa</a>
            <a href="{{ url('/') }}#fitur" class="flex min-h-11 items-center rounded-lg px-2 text-base font-bold text-forest transition-colors hover:bg-moss">Fitur</a>
            <a href="{{ url('/') }}#prinsip" class="flex min-h-11 items-center rounded-lg px-2 text-base font-bold text-forest transition-colors hover:bg-moss">Prinsip data</a>
            <x-ui.button-link href="{{ url('/peta') }}" class="mt-2 w-full" :aria-current="$isMapPage ? 'page' : null">Buka halaman peta</x-ui.button-link>
        </nav>
    </div>
</header>
