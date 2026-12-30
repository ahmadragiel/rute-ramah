@extends('layouts.app')

@section('title', 'RuteRamah | Peta Aksesibilitas Jalur Pedestrian')
@section('meta_description', 'RuteRamah membantu masyarakat menemukan informasi kondisi jalur pedestrian berdasarkan kebutuhan aksesibilitas untuk pengguna kursi roda, lansia, pengguna stroller, dan pejalan kaki.')

@section('content')
    <section class="overflow-hidden" aria-labelledby="hero-title">
        <div class="mx-auto grid max-w-6xl gap-12 px-5 pb-16 pt-12 sm:px-8 sm:pb-20 sm:pt-16 lg:grid-cols-12 lg:items-center lg:gap-10 lg:pb-24 lg:pt-20">
            <div class="lg:col-span-7 lg:pr-6">
                <p class="text-sm font-bold text-clay">Peta aksesibilitas jalur pedestrian</p>
                <h1 id="hero-title" class="mt-5 max-w-3xl font-display text-4xl font-semibold leading-[1.08] tracking-[-0.03em] text-forest sm:text-5xl lg:text-6xl">Jalur pedestrian yang lebih ramah untuk setiap langkah.</h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-muted">RuteRamah membantu masyarakat menemukan informasi kondisi jalur pejalan kaki berdasarkan kebutuhan aksesibilitas, untuk pengguna kursi roda, penyandang disabilitas, lansia, pengguna stroller, dan siapa pun yang berjalan kaki.</p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-ui.button-link href="{{ url('/peta') }}">Buka halaman peta</x-ui.button-link>
                    <x-ui.button-link href="#fitur" variant="secondary">Kenali atribut jalur</x-ui.button-link>
                </div>

                <p class="mt-6 max-w-xl border-l-2 border-clay pl-4 text-sm leading-6 text-muted">Tahap pengembangan keempat: peta dasar OpenStreetMap dan layer jalur pedestrian dari data komunitas OSM tersedia di halaman peta. Data OSM belum diverifikasi RuteRamah dan belum ada penilaian aksesibilitas terverifikasi.</p>
            </div>

            <aside class="w-full lg:col-span-5" aria-label="Ilustrasi atribut jalur yang akan dipetakan">
                <div class="rounded-3xl bg-forest p-6 text-paper sm:p-8">
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm font-bold text-clay-light">Ilustrasi atribut jalur</p>
                        <x-ui.icon name="route" class="h-6 w-6 text-clay-light" />
                    </div>

                    <h2 class="mt-5 font-display text-2xl font-semibold leading-tight text-cream sm:text-3xl">Yang perlu terbaca di lapangan.</h2>
                    <p class="mt-3 text-sm leading-6 text-moss">Bukan data lokasi. Ini daftar atribut yang akan dipetakan setelah survei lapangan dan verifikasi tersedia.</p>

                    <svg class="mt-6 h-14 w-full text-paper" viewBox="0 0 320 56" width="320" height="56" fill="none" aria-hidden="true" focusable="false">
                        <path d="M8 42C58 42 64 16 116 16C166 16 176 40 224 40C262 40 278 26 312 14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 8" />
                        <circle cx="8" cy="42" r="4" fill="#A63A20" stroke="#F6F1E5" stroke-width="1.5" />
                        <circle cx="116" cy="16" r="4" fill="#A63A20" stroke="#F6F1E5" stroke-width="1.5" />
                        <circle cx="224" cy="40" r="4" fill="#A63A20" stroke="#F6F1E5" stroke-width="1.5" />
                        <circle cx="312" cy="14" r="4" fill="#A63A20" stroke="#F6F1E5" stroke-width="1.5" />
                    </svg>

                    <ol class="mt-4 divide-y divide-paper/15 border-t border-paper/15">
                        <li class="flex gap-4 py-4">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-clay text-xs font-bold text-cream" aria-hidden="true">1</span>
                            <div>
                                <p class="font-bold text-cream">Permukaan</p>
                                <p class="mt-1 text-sm leading-6 text-moss">Rata, menanjak, berlubang, atau licin.</p>
                            </div>
                        </li>
                        <li class="flex gap-4 py-4">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-clay text-xs font-bold text-cream" aria-hidden="true">2</span>
                            <div>
                                <p class="font-bold text-cream">Hambatan</p>
                                <p class="mt-1 text-sm leading-6 text-moss">Parkir, tiang, tangga, atau benda yang mempersempit jalur.</p>
                            </div>
                        </li>
                        <li class="flex gap-4 py-4">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-clay text-xs font-bold text-cream" aria-hidden="true">3</span>
                            <div>
                                <p class="font-bold text-cream">Fasilitas</p>
                                <p class="mt-1 text-sm leading-6 text-moss">Ramp, ubin pemandu, penyeberangan, dan penerangan.</p>
                            </div>
                        </li>
                        <li class="flex gap-4 py-4">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-clay text-xs font-bold text-cream" aria-hidden="true">4</span>
                            <div>
                                <p class="font-bold text-cream">Kenyamanan</p>
                                <p class="mt-1 text-sm leading-6 text-moss">Lebar jalur, keteduhan, dan kondisi sekitar.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </aside>
        </div>
    </section>

    <section id="untuk-siapa" aria-labelledby="untuk-siapa-title" class="border-y border-line bg-moss">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-5">
                <p class="text-sm font-bold text-clay">Untuk siapa</p>
                <h2 id="untuk-siapa-title" class="mt-3 font-display text-3xl font-semibold leading-tight tracking-[-0.02em] text-forest sm:text-4xl">Satu jalur belum tentu terasa sama bagi semua orang.</h2>
                <p class="mt-5 text-base leading-7 text-muted">Kebutuhan mobilitas berbeda. Karena itu informasi jalur perlu menunjukkan kondisi nyata, bukan satu label umum yang berlaku untuk semua.</p>
            </div>

            <dl class="divide-y divide-forest/15 border-t border-forest/15 lg:col-span-7">
                <div class="grid gap-1 py-4 sm:grid-cols-[11rem_1fr] sm:gap-6">
                    <dt class="font-bold text-forest">Pengguna kursi roda</dt>
                    <dd class="text-sm leading-6 text-muted">Butuh informasi lebar jalur, kemiringan, permukaan, dan ruang manuver.</dd>
                </div>
                <div class="grid gap-1 py-4 sm:grid-cols-[11rem_1fr] sm:gap-6">
                    <dt class="font-bold text-forest">Penyandang disabilitas</dt>
                    <dd class="text-sm leading-6 text-muted">Butuh kepastian hambatan, fasilitas penyeberangan, dan penanda yang dapat dipahami.</dd>
                </div>
                <div class="grid gap-1 py-4 sm:grid-cols-[11rem_1fr] sm:gap-6">
                    <dt class="font-bold text-forest">Lansia</dt>
                    <dd class="text-sm leading-6 text-muted">Butuh jalur yang tidak melelahkan, mudah dijangkau, dan cukup tenang untuk dilalui.</dd>
                </div>
                <div class="grid gap-1 py-4 sm:grid-cols-[11rem_1fr] sm:gap-6">
                    <dt class="font-bold text-forest">Pengguna stroller</dt>
                    <dd class="text-sm leading-6 text-muted">Butuh jalur yang cukup lebar dan bebas dari hambatan yang memaksa angkat atau memutar.</dd>
                </div>
                <div class="grid gap-1 py-4 sm:grid-cols-[11rem_1fr] sm:gap-6">
                    <dt class="font-bold text-forest">Masyarakat umum</dt>
                    <dd class="text-sm leading-6 text-muted">Butuh gambaran kondisi jalur sehari-hari untuk memilih rute yang lebih nyaman.</dd>
                </div>
            </dl>
        </div>
    </section>

    <section id="fitur" aria-labelledby="fitur-title" class="bg-paper">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-24">
            <div class="max-w-2xl">
                <p class="text-sm font-bold text-clay">Fitur utama</p>
                <h2 id="fitur-title" class="mt-3 font-display text-3xl font-semibold leading-tight tracking-[-0.02em] text-forest sm:text-4xl">Informasi yang membantu sebelum melangkah.</h2>
                <p class="mt-5 text-base leading-7 text-muted">RuteRamah disiapkan untuk membaca kondisi jalur dari beberapa sudut yang paling memengaruhi kenyamanan perjalanan.</p>
            </div>

            <div class="mt-12 grid gap-10 lg:grid-cols-12 lg:gap-12">
                <article class="border-t-2 border-forest pt-6 lg:col-span-7">
                    <x-ui.icon name="surface" class="h-7 w-7 text-clay" />
                    <h3 class="mt-4 font-display text-2xl font-semibold text-forest sm:text-3xl">Profil kondisi fisik jalur</h3>
                    <p class="mt-3 max-w-xl text-base leading-7 text-muted">Permukaan, kemiringan, lebar, dan ruang manuver ditampilkan sebagai atribut terpisah supaya Anda bisa menilai kecocokan dengan cara bergerak.</p>

                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        <li class="flex gap-3 text-sm leading-6 text-ink">
                            <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                            Permukaan dan kerataan
                        </li>
                        <li class="flex gap-3 text-sm leading-6 text-ink">
                            <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                            Kemiringan dan elevasi
                        </li>
                        <li class="flex gap-3 text-sm leading-6 text-ink">
                            <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                            Lebar serta ruang manuver
                        </li>
                        <li class="flex gap-3 text-sm leading-6 text-ink">
                            <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                            Penghalang di badan jalur
                        </li>
                    </ul>
                </article>

                <div class="grid gap-10 lg:col-span-5">
                    <article class="border-t border-line pt-6">
                        <x-ui.icon name="mobility" class="h-7 w-7 text-clay" />
                        <h3 class="mt-4 font-display text-2xl font-semibold text-forest">Pilihan sesuai kebutuhan mobilitas</h3>
                        <p class="mt-3 text-base leading-7 text-muted">Filter kebutuhan membantu menyaring jalur berdasarkan pengalaman pengguna kursi roda, lansia, pengguna stroller, atau pejalan kaki umum.</p>
                    </article>

                    <article class="border-t border-line pt-6">
                        <x-ui.icon name="crossing" class="h-7 w-7 text-clay" />
                        <h3 class="mt-4 font-display text-2xl font-semibold text-forest">Konteks penyeberangan dan hambatan</h3>
                        <p class="mt-3 text-base leading-7 text-muted">Informasi ramp, ubin pemandu, penyeberangan, dan titik akses membantu melihat sambungan antarsegmen jalur.</p>
                    </article>
                </div>
            </div>

            <p class="mt-10 max-w-2xl border-l-2 border-clay pl-4 text-sm leading-6 text-muted">Fitur di atas menjadi arah pengembangan modul pemetaan. Peta dasar dan layer jalur OSM sudah aktif, tetapi atribut hasil survei lapangan dan verifikasi RuteRamah belum terhubung ke data lokasi.</p>
        </div>
    </section>

    <section id="prinsip" aria-labelledby="prinsip-title" class="bg-forest text-paper">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <p class="text-sm font-bold text-clay-light">Prinsip data</p>
                <h2 id="prinsip-title" class="mt-3 font-display text-3xl font-semibold leading-tight tracking-[-0.02em] text-cream sm:text-4xl">Kami tidak melabeli jalur sebagai aman tanpa data yang cukup.</h2>
                <p class="mt-6 max-w-2xl text-base leading-7 text-moss">RuteRamah akan menampilkan kondisi yang terukur dan sumber informasinya. Jika sebuah atribut belum diverifikasi, tampilannya harus jujur mengatakan demikian.</p>
            </div>

            <div class="lg:col-span-5 lg:self-end">
                <ul class="space-y-5 border-l border-paper/20 pl-6">
                    <li>
                        <p class="font-bold text-cream">Kondisi, bukan janji.</p>
                        <p class="mt-1 text-sm leading-6 text-moss">Label mengikuti hasil pengamatan, bukan asumsi.</p>
                    </li>
                    <li>
                        <p class="font-bold text-cream">Konteks, bukan satu label.</p>
                        <p class="mt-1 text-sm leading-6 text-moss">Kebutuhan pengguna kursi roda dan pejalan kaki umum bisa berbeda pada jalur yang sama.</p>
                    </li>
                    <li>
                        <p class="font-bold text-cream">Terbuka pada ketidakpastian.</p>
                        <p class="mt-1 text-sm leading-6 text-moss">Atribut yang belum diverifikasi ditandai jelas dan tidak dianggap selesai.</p>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section aria-labelledby="cta-title" class="bg-clay text-cream">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-14 sm:px-8 lg:flex-row lg:items-center lg:justify-between lg:py-16">
            <div class="max-w-2xl">
                <h2 id="cta-title" class="font-display text-3xl font-semibold leading-tight tracking-[-0.02em] text-cream sm:text-4xl">Lihat peta jalur Kota Depok.</h2>
                <p class="mt-4 text-base leading-7 text-cream">Peta dasar OpenStreetMap dan layer jalur OSM dapat dijelajahi. Data OSM adalah data komunitas yang belum diverifikasi RuteRamah, dan halaman peta menjelaskan batasannya.</p>
            </div>
            <x-ui.button-link href="{{ url('/peta') }}#status" variant="light" class="shrink-0">Buka halaman peta</x-ui.button-link>
        </div>
    </section>
@endsection
