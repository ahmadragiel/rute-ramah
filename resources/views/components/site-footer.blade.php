<footer class="bg-forest-deep text-paper">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-12 sm:px-8 lg:grid-cols-12 lg:gap-8 lg:py-16">
        <div class="lg:col-span-5">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-3 rounded-lg text-paper focus-visible:outline-focus-light" aria-label="RuteRamah, kembali ke beranda">
                <x-brand-mark class="h-10 w-10" />
                <span class="font-display text-xl font-semibold tracking-[-0.02em] text-cream">RuteRamah</span>
            </a>
            <p class="mt-4 max-w-md text-sm leading-6 text-moss">Platform pemetaan aksesibilitas jalur pedestrian untuk membantu masyarakat memilih perjalanan yang lebih sesuai dengan kebutuhan mobilitas.</p>
        </div>

        <div class="lg:col-span-3">
            <h2 class="text-sm font-bold text-cream">Jelajahi</h2>
            <ul class="mt-3 space-y-1">
                <li><a href="{{ url('/') }}#untuk-siapa" class="inline-flex min-h-11 items-center text-sm text-moss underline-offset-4 transition-colors hover:text-cream hover:underline focus-visible:outline-focus-light">Untuk siapa</a></li>
                <li><a href="{{ url('/') }}#fitur" class="inline-flex min-h-11 items-center text-sm text-moss underline-offset-4 transition-colors hover:text-cream hover:underline focus-visible:outline-focus-light">Fitur utama</a></li>
                <li><a href="{{ url('/') }}#prinsip" class="inline-flex min-h-11 items-center text-sm text-moss underline-offset-4 transition-colors hover:text-cream hover:underline focus-visible:outline-focus-light">Prinsip data</a></li>
                <li><a href="{{ url('/peta') }}" class="inline-flex min-h-11 items-center text-sm text-moss underline-offset-4 transition-colors hover:text-cream hover:underline focus-visible:outline-focus-light">Peta jalur Depok</a></li>
            </ul>
        </div>

        <div class="lg:col-span-4">
            <h2 class="text-sm font-bold text-cream">Catatan tahap keempat</h2>
            <p class="mt-4 text-sm leading-6 text-moss">Peta dasar OpenStreetMap dan layer jalur dari data komunitas OSM tersedia di halaman peta. Data OSM belum diverifikasi RuteRamah. Penilaian aksesibilitas, pencarian lokasi, dan rute pedestrian belum tersedia.</p>
        </div>
    </div>

    <div class="border-t border-paper/15">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-5 text-xs leading-5 text-moss sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>&copy; {{ date('Y') }} RuteRamah. Dibangun untuk jalur pedestrian yang lebih inklusif.</p>
            <p>Fokus: aksesibilitas, kejelasan, dan data yang dapat diverifikasi.</p>
        </div>
    </div>
</footer>
