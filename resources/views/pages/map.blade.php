@extends('layouts.app')

@php
    $classifications = $mapConfig['data']['classifications'];
@endphp

@section('title', 'Peta Jalur Pedestrian Kota Depok | RuteRamah')
@section('meta_description', 'Peta dasar OpenStreetMap dan layer jalur pedestrian dari data komunitas OSM di Kota Depok. Data OSM belum diverifikasi RuteRamah dan bukan penilaian aksesibilitas.')

@section('content')
    <section class="bg-paper" aria-labelledby="map-title" data-report-root>
        <div class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-14">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-forest underline decoration-clay decoration-2 underline-offset-4 transition-colors hover:text-clay">Kembali ke beranda</a>

            <div class="mt-5 max-w-3xl">
                <p class="text-sm font-bold text-clay">Peta wilayah</p>
                <h1 id="map-title" class="mt-3 font-display text-4xl font-semibold leading-[1.08] tracking-[-0.03em] text-forest sm:text-5xl">Peta jalur pedestrian Kota Depok.</h1>
                <p class="mt-5 max-w-2xl text-lg leading-8 text-muted">Peta dasar OpenStreetMap menunjukkan jalan dan kawasan. Layer jalur pedestrian menampilkan geometri way OSM yang sudah diimpor ke database RuteRamah. Data ini berasal dari komunitas OpenStreetMap, belum diverifikasi RuteRamah, dan bukan penilaian aman atau ramah kursi roda.</p>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                <button type="button" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-clay px-5 py-3 text-base font-bold leading-tight text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep" data-report-open>
                    Laporkan Kondisi Jalur
                </button>
                <p class="max-w-xl text-sm leading-6 text-muted">Temukan trotoar terhalang, permukaan rusak, atau penyeberangan berbahaya? Kirim laporan anonim. Laporan ditinjau dahulu dan tidak otomatis menjadi verifikasi resmi.</p>
            </div>

            @if (session('report_success'))
                <div class="mt-6 rounded-xl border border-forest bg-cream p-4 sm:p-5" role="status">
                    <p class="font-bold text-forest">Laporan berhasil dikirim dan menunggu peninjauan.</p>
                    <p class="mt-1 text-sm leading-6 text-muted">Nomor referensi laporan: <code class="break-all font-mono font-bold text-forest">{{ session('report_success.public_reference') }}</code></p>
                </div>
            @endif

            @if (session('report_error'))
                <div class="mt-6 rounded-xl border border-clay bg-cream p-4 sm:p-5" role="alert">
                    <p class="font-bold text-forest">{{ session('report_error') }}</p>
                </div>
            @endif

            <noscript>
                <style>[data-map-loading] { display: none; }</style>
                <p class="mt-6 max-w-3xl rounded-xl border border-clay bg-cream p-4 text-sm font-bold leading-6 text-ink">Peta interaktif dan formulir laporan memerlukan JavaScript. Aktifkan JavaScript di browser Anda untuk menggunakan peta dan mengirim laporan, atau baca penjelasan tekstual di bagian bawah halaman ini.</p>
            </noscript>

            <div class="mt-8 grid gap-6 lg:grid-cols-12 lg:gap-8">
                <section class="min-w-0 lg:col-span-8" aria-labelledby="map-panel-title">
                    <h2 id="map-panel-title" class="sr-only">Peta interaktif kawasan Kota Depok</h2>

                    <div class="rounded-2xl border border-line bg-cream" data-map-root data-map-state="loading" aria-busy="true">
                        <div class="relative z-10 grid grid-cols-2 gap-2 rounded-t-2xl bg-paper p-3 sm:flex sm:flex-wrap sm:items-center sm:px-4" role="group" aria-label="Kontrol peta">
                            <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-forest bg-cream px-2 text-sm font-bold sm:gap-2 sm:px-3 text-forest transition-colors hover:bg-moss active:bg-moss disabled:cursor-not-allowed disabled:border-line disabled:bg-paper disabled:text-muted sm:w-auto" data-map-control="zoom-out" disabled>
                                <x-ui.icon name="zoom-out" class="h-4 w-4 shrink-0" />
                                Perkecil
                            </button>
                            <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-forest bg-cream px-2 text-sm font-bold sm:gap-2 sm:px-3 text-forest transition-colors hover:bg-moss active:bg-moss disabled:cursor-not-allowed disabled:border-line disabled:bg-paper disabled:text-muted sm:w-auto" data-map-control="zoom-in" disabled>
                                <x-ui.icon name="zoom-in" class="h-4 w-4 shrink-0" />
                                Perbesar
                            </button>
                            <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-forest bg-cream px-2 text-sm font-bold sm:gap-2 sm:px-3 text-forest transition-colors hover:bg-moss active:bg-moss disabled:cursor-not-allowed disabled:border-line disabled:bg-paper disabled:text-muted sm:ml-auto sm:w-auto" data-map-control="reset" disabled>
                                <x-ui.icon name="reset" class="h-4 w-4 shrink-0" />
                                Awal Depok
                            </button>
                            <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-forest bg-cream px-2 text-sm font-bold sm:gap-2 sm:px-3 text-forest transition-colors hover:bg-moss active:bg-moss disabled:cursor-not-allowed disabled:border-line disabled:bg-paper disabled:text-muted sm:w-auto" data-map-control="location" aria-busy="false" disabled>
                                <x-ui.icon name="locate" class="h-4 w-4 shrink-0" />
                                <span data-location-label>Lokasi saya</span>
                            </button>
                        </div>

                        <div data-report-pick-bar hidden class="border-t border-clay bg-cream px-4 py-3" role="region" aria-labelledby="report-pick-title">
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0">
                                    <p id="report-pick-title" data-report-pick-title tabindex="-1" class="font-display text-lg font-semibold leading-tight text-forest">Pilih lokasi laporan di peta</p>
                                    <p data-report-pick-status role="status" aria-live="polite" class="mt-1 text-sm leading-6 text-muted">Klik peta untuk menandai titik, pilih segmen OSM, atau tekan Pakai pusat peta.</p>
                                </div>
                                <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss" data-report-pick-center>Pakai pusat peta</button>
                                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss" data-report-pick-locate>Lokasi Saya</button>
                                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-forest px-3 text-sm font-bold text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep" data-report-pick-done>Selesai</button>
                                </div>
                            </div>
                        </div>

                        <div class="relative border-t border-line">
                            <div
                                id="peta-interaktif"
                                class="rr-map relative z-0 h-[420px] w-full sm:h-[520px] lg:h-[600px]"
                                role="application"
                                aria-label="Peta interaktif kawasan Kota Depok"
                                aria-describedby="map-instructions"
                                tabindex="0"
                                data-map-canvas
                                inert
                            ></div>

                            <div class="absolute inset-0 z-10 flex items-center justify-center bg-paper px-5 py-8 text-center" data-map-feedback>
                                <div class="max-w-sm" data-map-loading role="status">
                                    <span class="mx-auto block h-10 w-10 rounded-full border-2 border-line border-t-forest motion-safe:animate-spin" aria-hidden="true"></span>
                                    <p class="mt-4 font-display text-xl font-semibold text-forest">Memuat peta dasar...</p>
                                    <p class="mt-2 text-sm leading-6 text-muted">Menghubungkan ke ubin OpenStreetMap untuk kawasan Kota Depok.</p>
                                </div>

                                <div class="max-w-md" data-map-error role="alert" hidden>
                                    <x-ui.icon name="map" class="mx-auto h-8 w-8 text-clay" />
                                    <p class="mt-3 font-display text-2xl font-semibold text-forest">Peta belum dapat dimuat.</p>
                                    <p class="mt-2 text-sm leading-6 text-muted" data-map-error-message>Periksa koneksi internet Anda, lalu coba muat ulang peta.</p>
                                    <button type="button" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-forest px-4 text-sm font-bold text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep" data-map-retry>Coba muat ulang peta</button>
                                </div>

                                <noscript>
                                    <div class="max-w-sm">
                                        <x-ui.icon name="map" class="mx-auto h-8 w-8 text-clay" />
                                        <p class="mt-3 font-display text-2xl font-semibold text-forest">Peta interaktif tidak dapat ditampilkan.</p>
                                        <p class="mt-2 text-sm leading-6 text-muted">JavaScript sedang nonaktif di browser ini. Aktifkan JavaScript untuk memuat peta, atau baca penjelasan tekstual di bawah halaman.</p>
                                    </div>
                                </noscript>
                            </div>
                        </div>

                        <div class="border-t border-line bg-paper px-4 py-3 text-sm leading-6" data-layer-panel data-layer-state="loading" aria-live="polite" aria-busy="true">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                <div class="min-w-0">
                                    <div class="flex items-start gap-2.5" data-layer-loading role="status">
                                        <span class="mt-1 block h-4 w-4 shrink-0 rounded-full border-2 border-line border-t-forest motion-safe:animate-spin" aria-hidden="true"></span>
                                        <p class="text-muted">Memuat layer jalur pedestrian OSM dari database RuteRamah...</p>
                                    </div>
                                    <div class="flex items-start gap-2.5" data-layer-ready hidden>
                                        <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-forest" aria-hidden="true"></span>
                                        <p class="text-muted"><span class="font-bold text-forest" data-layer-count>0</span> segmen jalur OSM ditampilkan. Pilih garis di peta untuk melihat detail dan tag OSM.</p>
                                    </div>
                                    <div class="flex items-start gap-2.5" data-layer-empty hidden>
                                        <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-muted" aria-hidden="true"></span>
                                        <p class="text-muted">Belum ada segmen jalur pedestrian OSM di database. Peta dasar tetap dapat dijelajahi; layer akan terisi setelah impor data OSM dilakukan di server.</p>
                                    </div>
                                    <div class="flex items-start gap-2.5" data-layer-error role="alert" hidden>
                                        <x-ui.icon name="map" class="mt-0.5 h-5 w-5 shrink-0 text-clay" />
                                        <div>
                                            <p class="font-bold text-forest">Layer jalur OSM belum dapat dimuat.</p>
                                            <p class="mt-1 text-muted" data-layer-error-message>Periksa koneksi internet Anda, lalu coba lagi. Peta dasar tetap dapat digunakan.</p>
                                            <button type="button" class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss" data-layer-retry>Coba muat layer</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 flex flex-col gap-2 border-t border-line bg-cream px-4 py-3 text-sm leading-6 sm:flex-row sm:items-start sm:justify-between sm:gap-6">
                            <p class="max-w-xl text-muted" role="status" aria-live="polite" data-map-message>Peta dasar dimuat dari OpenStreetMap. Tekan Lokasi saya untuk menampilkan posisi Anda; izin lokasi baru diminta setelah tombol ditekan dan koordinat tidak dikirim ke server.</p>
                            <p class="rr-map-attribution text-muted sm:max-w-xs sm:text-right">
                                Peta dasar: {!! $mapConfig['tile']['attribution'] !!}<br>
                                Data jalur OSM: © kontributor OpenStreetMap, <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">lisensi ODbL</a>.
                            </p>
                        </div>
                    </div>

                    <p id="map-instructions" class="mt-3 text-sm leading-6 text-muted">Peta dapat digunakan dengan keyboard. Setelah fokus berada di area peta, gunakan tombol panah untuk menggeser tampilan serta tombol plus atau minus untuk memperbesar dan memperkecil. Garis jalur OSM juga dapat difokuskan dengan Tab lalu dipilih dengan Enter atau Spasi untuk membuka detail. Tombol di atas peta dapat diaktifkan dengan Tab lalu Enter atau Spasi. Pengguna pembaca layar dapat membaca ringkasan tekstual di bawah.</p>
                </section>

                <aside id="status" class="min-w-0 lg:col-span-4" aria-labelledby="status-title">
                    <section class="mb-6 rounded-2xl border border-line bg-cream p-5 sm:p-6" data-feature-detail aria-labelledby="feature-detail-title" hidden>
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-sm font-bold text-clay">Detail objek OSM</p>
                                <h2 id="feature-detail-title" class="mt-2 font-display text-xl font-semibold leading-tight text-forest" data-feature-name>Tanpa nama di OSM</h2>
                            </div>
                            <button type="button" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss" data-feature-close aria-label="Tutup detail objek">Tutup</button>
                        </div>

                        <p class="mt-3 text-sm font-bold text-forest" data-feature-classification>Klasifikasi belum diketahui</p>
                        <p class="mt-1 text-sm leading-6 text-muted" data-feature-description></p>

                        <dl class="mt-4 divide-y divide-line border-t border-line text-sm">
                            <div class="py-3">
                                <dt class="font-bold text-forest">Tag highway</dt>
                                <dd class="mt-1 break-words text-muted" data-feature-highway>Tidak diketahui</dd>
                            </div>
                            <div class="py-3">
                                <dt class="font-bold text-forest">Sumber</dt>
                                <dd class="mt-1 break-words text-muted">
                                    <a href="https://www.openstreetmap.org/copyright" class="font-bold text-forest underline decoration-clay decoration-2 underline-offset-4 transition-colors hover:text-clay" data-feature-source target="_blank" rel="noopener noreferrer">OpenStreetMap</a>
                                </dd>
                            </div>
                            <div class="py-3">
                                <dt class="font-bold text-forest">Terakhir diubah di OSM</dt>
                                <dd class="mt-1 text-muted" data-feature-updated>Tidak diketahui</dd>
                            </div>
                            <div class="py-3">
                                <dt class="font-bold text-forest">Terakhir disinkronkan</dt>
                                <dd class="mt-1 text-muted" data-feature-synced>Tidak diketahui</dd>
                            </div>
                        </dl>

                        <div class="mt-4">
                            <h3 class="font-display text-lg font-semibold text-forest">Tag relevan tercatat</h3>
                            <dl class="mt-2 divide-y divide-line border-t border-line text-sm" data-feature-tags></dl>
                            <p class="mt-2 text-sm leading-6 text-muted" data-feature-tags-empty hidden>Belum ada tag relevan yang tercatat pada objek ini di data OSM.</p>
                        </div>

                        <div class="mt-4">
                            <h3 class="font-display text-lg font-semibold text-forest">Belum diketahui dari data OSM</h3>
                            <p class="mt-1 text-sm leading-6 text-muted">Atribut berikut tidak tercatat pada objek ini. Tag yang kosong tidak berarti fasilitas tidak ada.</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-6 text-muted" data-feature-unknown></ul>
                        </div>

                        <p class="mt-4 border-t border-line pt-4 text-xs leading-5 text-muted">Data komunitas OpenStreetMap, belum diverifikasi RuteRamah. Warna dan pola garis hanya membedakan jenis objek, bukan penilaian aman atau ramah kursi roda.</p>
                    </section>

                    <div class="rounded-3xl bg-forest p-6 text-paper sm:p-7">
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-sm font-bold text-clay-light">Status data</p>
                            <x-ui.icon name="map" class="h-6 w-6 text-clay-light" />
                        </div>
                        <h2 id="status-title" class="mt-4 font-display text-2xl font-semibold leading-tight text-cream">Peta dasar aktif. Data jalur OSM berasal dari komunitas.</h2>
                        <p class="mt-4 text-sm leading-6 text-moss">OpenStreetMap memberi konteks jalan dan kawasan. Layer jalur menampilkan geometri way OSM yang sudah diimpor ke database RuteRamah. Data OSM belum diverifikasi RuteRamah dan tidak menyatakan jalur aman atau ramah kursi roda. Bila layer kosong, berarti belum ada data OSM yang diimpor.</p>

                        <dl class="mt-6 divide-y divide-paper/15 border-t border-paper/15 text-sm">
                            <div class="py-4">
                                <dt class="font-bold text-cream">Yang tampil saat ini</dt>
                                <dd class="mt-1 leading-6 text-moss">Peta dasar OpenStreetMap di sekitar Kota Depok dan layer garis way pedestrian dari data OSM yang tersedia di database.</dd>
                            </div>
                            <div class="py-4">
                                <dt class="font-bold text-cream">Sumber data jalur</dt>
                                <dd class="mt-1 leading-6 text-moss">OpenStreetMap melalui ekspor lokal yang diimpor ke server. Data komunitas ini berlisensi ODbL dan belum diverifikasi RuteRamah. <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="font-bold text-cream underline decoration-clay-light decoration-2 underline-offset-4 transition-colors hover:text-clay-light">Baca atribusi OpenStreetMap</a>.</dd>
                            </div>
                            <div class="py-4">
                                <dt class="font-bold text-cream">Penilaian aksesibilitas</dt>
                                <dd class="mt-1 leading-6 text-moss">Belum ada penilaian terverifikasi yang ditampilkan. Warna dan pola garis hanya membedakan klasifikasi objek OSM, bukan tingkat keselamatan atau aksesibilitas.</dd>
                            </div>
                            <div class="py-4">
                                <dt class="font-bold text-cream">Lokasi Anda</dt>
                                <dd class="mt-1 leading-6 text-moss">Hanya diminta setelah tombol Lokasi saya ditekan, diproses di browser, dan tidak dikirim atau disimpan di server.</dd>
                            </div>
                            <div class="py-4">
                                <dt class="font-bold text-cream">Laporan masyarakat</dt>
                                <dd class="mt-1 leading-6 text-moss">Laporan kondisi jalur dikirim secara anonim dan selalu berstatus menunggu peninjauan. Laporan yang belum diverifikasi tidak ditampilkan di peta dan bukan penilaian resmi RuteRamah.</dd>
                            </div>
                            <div class="py-4">
                                <dt class="font-bold text-cream">Legenda</dt>
                                <dd class="mt-3">
                                    <ul class="space-y-2.5 text-sm leading-6 text-moss">
                                        @foreach ($classifications as $classification)
                                            <li class="flex items-start gap-3">
                                                <svg class="mt-2 h-3 w-8 shrink-0" viewBox="0 0 32 12" aria-hidden="true" focusable="false">
                                                    <line x1="2" y1="6" x2="30" y2="6" stroke="{{ $classification['color'] }}" stroke-width="{{ $classification['weight'] }}" stroke-linecap="round" @if ($classification['dash_array']) stroke-dasharray="{{ $classification['dash_array'] }}" @endif />
                                                </svg>
                                                <span>{{ $classification['label'] }}</span>
                                            </li>
                                        @endforeach
                                        <li class="flex items-start gap-3 border-t border-paper/15 pt-2.5">
                                            <span class="mt-2 h-3 w-3 shrink-0 rounded-full border-2 border-cream bg-clay" aria-hidden="true"></span>
                                            <span>Titik lokasi Anda, muncul hanya setelah izin lokasi diberikan.</span>
                                        </li>
                                    </ul>
                                    <p class="mt-3 text-xs leading-5 text-moss">Legenda membedakan jenis objek OSM, bukan menilai keamanan atau aksesibilitas jalur.</p>
                                </dd>
                            </div>
                        </dl>

                        <x-ui.button-link href="{{ url('/') }}#prinsip" variant="light" class="mt-2 w-full">Baca prinsip data</x-ui.button-link>
                    </div>
                </aside>
            </div>

            <section class="mt-8 rounded-2xl border border-line bg-cream p-6 sm:p-8" aria-labelledby="map-text-title">
                <div class="max-w-3xl">
                    <p class="text-sm font-bold text-clay">Penjelasan tekstual</p>
                    <h2 id="map-text-title" class="mt-3 font-display text-2xl font-semibold leading-tight text-forest sm:text-3xl">Isi peta untuk pembaca layar dan pengguna tanpa peta visual.</h2>
                    <p class="mt-4 text-base leading-7 text-muted">Peta interaktif membutuhkan JavaScript dan koneksi internet untuk memuat ubin OpenStreetMap serta layer jalur OSM dari database RuteRamah. Jika Anda tidak dapat menggunakan peta visual, ringkasan berikut menjelaskan tampilan dan batasannya.</p>
                </div>

                <div class="mt-6 grid gap-8 border-t border-line pt-6 md:grid-cols-2">
                    <div>
                        <h3 class="font-display text-xl font-semibold text-forest">Yang dapat dilakukan</h3>
                        <ul class="mt-3 space-y-2 text-sm leading-6 text-muted">
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Tampilan awal berpusat di kawasan Kota Depok, Jawa Barat, pada tingkat zoom {{ $mapConfig['zoom'] }}.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Tombol Perkecil dan Perbesar mengubah tingkat zoom. Tombol Awal Depok mengembalikan tampilan ke pusat dan zoom awal.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Tombol Lokasi saya meminta izin browser, lalu menandai perkiraan posisi Anda di peta. Koordinat tidak dikirim atau disimpan di server.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Garis jalur OSM di peta dapat dipilih dengan klik atau keyboard untuk membuka panel detail berisi nama, klasifikasi, ID way OSM, waktu pembaruan, tag relevan, dan daftar informasi yang belum diketahui.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Tombol Laporkan Kondisi Jalur membuka formulir anonim. Anda dapat menandai titik di peta, memilih segmen OSM, atau memakai pusat peta sebagai lokasi laporan.</span>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="font-display text-xl font-semibold text-forest">Yang ditampilkan dan batasannya</h3>
                        <ul class="mt-3 space-y-2 text-sm leading-6 text-muted">
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Layer hanya memuat way OSM dengan tag highway footway, pedestrian, steps, atau path dengan izin foot yes, designated, atau permissive yang sudah diimpor ke database.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Warna dan pola garis membedakan klasifikasi objek OSM. Garis tidak berarti jalur aman, ramah kursi roda, atau sudah diverifikasi RuteRamah.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Tag OSM yang kosong tidak berarti fasilitas tidak ada. Informasi yang tidak tercatat ditampilkan sebagai belum diketahui.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Belum ada penilaian aksesibilitas terverifikasi, rekomendasi rute, atau data survei lapangan RuteRamah yang digambar di peta. Laporan masyarakat yang dikirim melalui formulir berstatus menunggu peninjauan dan tidak ditampilkan di peta sampai ditinjau. Peta dasar bukan panduan keselamatan perjalanan.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                                <span>Data OSM berlisensi ODbL. Atribusi dan ketentuan penggunaan ada di <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="font-bold text-forest underline decoration-clay decoration-2 underline-offset-4 transition-colors hover:text-clay">halaman copyright OpenStreetMap</a>.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </div>

    <dialog data-report-dialog class="rr-report-dialog" aria-labelledby="report-dialog-title">
        <div class="flex max-h-[calc(100dvh-1rem)] flex-col sm:max-h-[calc(100dvh-2rem)]">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-line bg-paper px-4 py-4 sm:px-6">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-clay">Laporan kondisi jalur</p>
                    <h2 id="report-dialog-title" data-report-title tabindex="-1" class="mt-1 font-display text-2xl font-semibold leading-tight text-forest">Laporkan kondisi jalur pedestrian</h2>
                </div>
                <button type="button" data-report-close class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss">Tutup</button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-6">
                <div data-report-form-view>
                    <div data-report-error role="alert" tabindex="-1" hidden class="mb-4 rounded-xl border border-clay bg-paper p-4 text-sm font-bold leading-6 text-ink"></div>

                    <form data-report-form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" novalidate class="space-y-6">
                        @csrf
                        <div class="rr-honeypot" aria-hidden="true">
                            <label for="report-website">Situs web</label>
                            <input id="report-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                        </div>

                        <fieldset class="rounded-xl border border-line bg-paper p-4 sm:p-5">
                            <legend class="px-1 font-display text-lg font-semibold text-forest">1. Lokasi jalur</legend>
                            <div data-report-location-summary class="space-y-3">
                                <div data-report-location-empty>
                                    <p class="text-sm leading-6 text-muted">Tandai titik di peta, pilih segmen OSM, atau gunakan lokasi Anda saat ini. Anda juga dapat memakai pusat peta sebagai titik awal.</p>
                                </div>
                                <div data-report-location-selected hidden class="rounded-lg border border-forest bg-cream p-3">
                                    <p class="text-sm font-bold text-forest">Lokasi terpilih</p>
                                    <p class="mt-1 text-sm text-muted">Koordinat: <span class="font-bold text-ink" data-report-coordinates></span></p>
                                    <p data-report-segment-summary hidden class="mt-1 break-words text-sm font-bold text-forest"></p>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                                <button type="button" data-report-pick-map class="inline-flex min-h-11 items-center justify-center rounded-lg bg-forest px-3 text-sm font-bold text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep">Pilih di peta</button>
                                <button type="button" data-report-use-location class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss disabled:cursor-not-allowed disabled:border-line disabled:bg-paper disabled:text-muted">Lokasi Saya</button>
                                <button type="button" data-report-clear-location hidden class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss">Hapus lokasi</button>
                            </div>

                            <p data-field-error="location" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                            <p data-report-location-status role="status" aria-live="polite" class="mt-2 text-sm leading-6 text-muted"></p>
                            <p class="mt-2 text-xs leading-5 text-muted">Izin lokasi baru diminta setelah tombol Lokasi Saya ditekan. Koordinat hanya dikirim ke server saat laporan dikirim.</p>

                            <input type="hidden" name="latitude" value="" data-report-latitude>
                            <input type="hidden" name="longitude" value="" data-report-longitude>
                            <input type="hidden" name="pedestrian_segment_id" value="" data-report-segment-id>
                        </fieldset>

                        <div>
                            <label for="report-category" class="block font-display text-lg font-semibold text-forest">2. Kategori kondisi</label>
                            <select id="report-category" name="category" required aria-describedby="report-category-help report-category-error" class="mt-2 min-h-11 w-full rounded-lg border border-forest bg-cream px-3 py-2 text-base text-ink">
                                <option value="">Pilih kategori</option>
                                @foreach ($reportConfig['categories'] as $category)
                                    <option value="{{ $category['value'] }}">{{ $category['label'] }}</option>
                                @endforeach
                            </select>
                            <p id="report-category-help" data-report-category-help class="mt-2 text-sm leading-6 text-muted">Pilih kategori yang paling sesuai dengan kondisi yang Anda lihat.</p>
                            <p id="report-category-error" data-field-error="category" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                        </div>

                        <div>
                            <div class="flex items-baseline justify-between gap-3">
                                <label for="report-description" class="font-display text-lg font-semibold text-forest">3. Deskripsi kondisi</label>
                                <span data-report-description-count class="shrink-0 text-xs font-bold text-muted">0/{{ $reportConfig['max_description'] }}</span>
                            </div>
                            <textarea id="report-description" name="description" rows="4" required minlength="{{ $reportConfig['min_description'] }}" maxlength="{{ $reportConfig['max_description'] }}" aria-describedby="report-description-help report-description-error" class="mt-2 w-full rounded-lg border border-forest bg-cream px-3 py-2 text-base leading-7 text-ink"></textarea>
                            <p id="report-description-help" class="mt-2 text-sm leading-6 text-muted">Jelaskan kondisi yang Anda lihat, misalnya penghalang, kerusakan, atau bagian yang sulit dilalui. Jangan cantumkan nama, nomor telepon, atau alamat pribadi.</p>
                            <p id="report-description-error" data-field-error="description" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                        </div>

                        <div>
                            <label for="report-observed-at" class="block font-display text-lg font-semibold text-forest">4. Tanggal observasi</label>
                            <input id="report-observed-at" type="date" name="observed_at" value="{{ $reportConfig['today'] }}" max="{{ $reportConfig['today'] }}" required aria-describedby="report-observed-help report-observed-error" class="mt-2 min-h-11 w-full rounded-lg border border-forest bg-cream px-3 py-2 text-base text-ink sm:max-w-xs">
                            <p id="report-observed-help" class="mt-2 text-sm leading-6 text-muted">Isi tanggal Anda melihat kondisi ini. Tanggal tidak boleh di masa depan.</p>
                            <p id="report-observed-error" data-field-error="observed_at" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                        </div>

                        <div>
                            <label for="report-photos" class="block font-display text-lg font-semibold text-forest">5. Foto (opsional)</label>
                            <p id="report-photos-help" class="mt-1 text-sm leading-6 text-muted">Maksimal {{ $reportConfig['max_photos'] }} foto, ukuran maksimal 5 MB per foto. Format JPEG, PNG, atau WebP. Metadata kamera dan lokasi dihapus sebelum foto disimpan secara privat.</p>
                            <input id="report-photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="report-photos-help report-photos-counter report-photos-error" class="mt-3 block min-h-11 w-full rounded-lg border border-forest bg-cream px-3 py-2.5 text-sm text-ink file:mr-3 file:min-h-9 file:rounded-md file:border-0 file:bg-forest file:px-3 file:text-sm file:font-bold file:text-cream">
                            <p id="report-photos-counter" data-report-photo-counter class="mt-2 text-sm font-bold text-forest">0 dari {{ $reportConfig['max_photos'] }} foto dipilih.</p>
                            <p data-report-photo-empty class="mt-1 text-sm leading-6 text-muted">Belum ada foto dipilih.</p>
                            <ul data-report-photo-list class="mt-3 space-y-2"></ul>
                            <p id="report-photos-error" data-field-error="photos" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                        </div>

                        <div class="rounded-xl border border-line bg-paper p-4">
                            <label for="report-consent" class="flex min-h-11 items-start gap-3 py-1">
                                <input id="report-consent" type="checkbox" name="consent" value="1" required aria-describedby="report-consent-error" class="mt-1 h-5 w-5 shrink-0 accent-forest">
                                <span class="text-sm leading-6 text-ink">Saya memahami bahwa laporan ini membantu pemetaan aksesibilitas jalur pedestrian dan tidak otomatis menjadi verifikasi resmi RuteRamah. Laporan akan ditinjau sebelum statusnya berubah.</span>
                            </label>
                            <p id="report-consent-error" data-field-error="consent" hidden class="mt-2 text-sm font-bold leading-6 text-clay"></p>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="max-w-md text-xs leading-5 text-muted">Laporan dikirim tanpa nama, email, atau nomor telepon. Jangan mencantumkan data pribadi di deskripsi atau foto.</p>
                            <button type="submit" data-report-submit class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-lg bg-forest px-5 py-3 text-base font-bold leading-tight text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep disabled:cursor-not-allowed disabled:bg-muted">
                                <span data-report-submit-spinner hidden class="h-4 w-4 rounded-full border-2 border-cream/40 border-t-cream motion-safe:animate-spin" aria-hidden="true"></span>
                                <span data-report-submit-label>Kirim laporan</span>
                            </button>
                        </div>
                    </form>
                </div>

                <div data-report-success hidden role="status" aria-live="polite" class="py-2">
                    <p class="text-sm font-bold text-clay">Laporan terkirim</p>
                    <h2 data-report-success-title tabindex="-1" class="mt-2 font-display text-2xl font-semibold leading-tight text-forest">Terima kasih, laporan Anda sudah kami terima.</h2>
                    <p class="mt-3 text-sm leading-6 text-muted">Laporan ini berstatus <strong class="text-forest" data-report-success-status>Menunggu peninjauan</strong> dan belum diverifikasi. Simpan nomor referensi berikut untuk menanyakan tindak lanjut.</p>
                    <p class="mt-4 rounded-xl border border-forest bg-paper p-4 text-sm text-muted">Nomor referensi laporan:<br><code data-report-success-reference class="mt-1 inline-block break-all font-mono text-base font-bold text-forest"></code></p>
                    <p data-report-success-attachments class="mt-3 text-sm leading-6 text-muted"></p>
                    <div class="mt-5 flex flex-col gap-2 sm:flex-row">
                        <button type="button" data-report-another class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-4 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss">Kirim laporan lain</button>
                        <button type="button" data-report-success-close class="inline-flex min-h-11 items-center justify-center rounded-lg bg-forest px-4 text-sm font-bold text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep">Tutup</button>
                    </div>
                </div>
            </div>

            <div data-report-discard hidden class="shrink-0 border-t border-clay bg-paper px-4 py-4 sm:px-6" role="alertdialog" aria-labelledby="report-discard-title" aria-describedby="report-discard-desc">
                <h3 id="report-discard-title" class="font-display text-lg font-semibold text-forest">Buang perubahan laporan?</h3>
                <p id="report-discard-desc" class="mt-1 text-sm leading-6 text-muted">Isian dan foto yang belum dikirim akan hilang.</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                    <button type="button" data-report-discard-cancel class="inline-flex min-h-11 items-center justify-center rounded-lg border border-forest bg-cream px-4 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss">Lanjut mengisi</button>
                    <button type="button" data-report-discard-confirm class="inline-flex min-h-11 items-center justify-center rounded-lg bg-clay px-4 text-sm font-bold text-cream transition-colors hover:bg-forest-deep active:bg-forest-deep">Buang perubahan</button>
                </div>
            </div>
        </div>
    </dialog>
    </section>

    <script type="application/json" id="map-config">@json($mapConfig)</script>
    <script type="application/json" id="report-config">@json($reportConfig)</script>
@endsection
