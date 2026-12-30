# Panduan Pengembangan RuteRamah

## Status pengembangan

Tahap pertama menyiapkan fondasi Laravel, konfigurasi frontend Blade dan Tailwind CSS, identitas visual, homepage responsif, serta halaman peta. Tahap kedua mengaktifkan peta dasar interaktif Leaflet dan OpenStreetMap di `/peta` dengan tampilan awal kawasan Kota Depok. Tahap ketiga menambahkan fondasi database dan pemodelan data aksesibilitas untuk segmen pedestrian, penilaian segmen, laporan masyarakat, dan metadata lampiran laporan. Tahap keempat menambahkan impor lokal OpenStreetMap yang idempoten, endpoint GeoJSON read-only, serta layer jalur pedestrian OSM di halaman `/peta`. Tahap kelima menambahkan pengiriman laporan kondisi jalur pedestrian oleh masyarakat secara anonim melalui dialog formulir di `/peta`, lengkap dengan pemilihan lokasi atau segmen OSM, unggah hingga tiga foto yang dibersihkan metadatanya, penyimpanan privat, konfirmasi nomor referensi, rate limiting, honeypot, dan pengujian backend serta aksesibilitas.

Yang belum tersedia: data OSM produksi yang sudah diimpor, penilaian aksesibilitas terverifikasi, rekomendasi rute, pencarian lokasi, sistem routing, autentikasi peran moderator, dashboard admin, fitur verifikasi laporan, daftar publik laporan masyarakat, sinkronisasi periodik OSM, dan query spasial PostGIS. Formulir laporan yang tersedia hanya untuk pengiriman anonim berstatus `pending`; belum ada endpoint publik untuk mengubah status. Tidak ada data lokasi atau rute fiktif yang ditampilkan. Fixture pengujian OSM dan gambar tidak dianggap sebagai data produksi.

## Lingkungan lokal yang diperiksa

- PHP 8.2.12
- Composer 2.9.7
- Node.js 24.12.0
- npm 11.6.2
- Git 2.53.0

Laravel 13 membutuhkan PHP 8.3 atau lebih baru, sehingga proyek memakai Laravel 12 yang kompatibel dengan PHP 8.2.

## Database

Target aplikasi adalah PostgreSQL dengan ekstensi PostGIS. File `.env.example` sudah mengarah ke koneksi `pgsql` dengan nama database `ruteramah` dan kredensial placeholder.

Lingkungan lokal saat ini belum memiliki server PostgreSQL, PostGIS, atau ekstensi PHP `pdo_pgsql` dan `pgsql` yang aktif. Karena itu file `.env` lokal yang tidak ikut Git memakai SQLite agar aplikasi tetap dapat dijalankan pada tahap antarmuka.

### Menjalankan lokal dengan SQLite

Gunakan konfigurasi berikut di `.env` lokal:

```dotenv
APP_NAME=RuteRamah
APP_LOCALE=id
DB_CONNECTION=sqlite
# Hapus atau kosongkan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD.
```

Lalu siapkan database dan kunci aplikasi:

```bash
touch database/database.sqlite
php artisan key:generate
php artisan migrate
```

Di Windows PowerShell, buat file database dengan `New-Item -ItemType File -Path database/database.sqlite`.

Tahap ketiga menambahkan empat migration, Tahap keempat menambahkan migration `2026_12_30_000005_add_osm_metadata_to_pedestrian_segments_table.php` untuk kolom klasifikasi dan bounding box OSM, dan Tahap kelima menambahkan migration `2026_12_30_000006_add_public_reference_to_accessibility_reports_table.php` untuk kolom UUID `public_reference` yang unik. Jalankan `php artisan migrate` untuk membuat tabel bawaan Laravel, tabel aksesibilitas, kolom metadata OSM, dan referensi publik laporan. Jangan gunakan `migrate:fresh` pada database lokal yang berisi data tanpa cadangan dan persetujuan. Rincian tabel, relasi, dan constraint ada di `docs/ARSITEKTUR-DATA.md`.

### Beralih ke PostgreSQL dan PostGIS

1. Pasang PostgreSQL dan PostGIS.
2. Aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini`.
3. Buat database `ruteramah`.
4. Jalankan `CREATE EXTENSION IF NOT EXISTS postgis;` pada database tersebut.
5. Salin nilai `DB_*` dari `.env.example` ke `.env`, lalu jalankan `php artisan migrate`.

Skema Tahap 3 dan Tahap 4 memakai tipe portable Laravel seperti `enum`, `jsonb`, `decimal`, dan foreign key tanpa tipe khusus PostGIS, sehingga migration yang sama dirancang berjalan di SQLite dan PostgreSQL. Kolom bounding box dipakai untuk filter `bbox` yang portabel. PostGIS disiapkan untuk tahap spasial berikutnya, bukan dipakai oleh migration saat ini.

## Fondasi data aksesibilitas

Tahap ketiga menambahkan model data berikut:

- `pedestrian_segments`: segmen jalur pedestrian dari sumber `osm` atau `manual` dengan geometri sementara berbentuk GeoJSON. Kombinasi `source`, `source_type`, dan `source_id` unik untuk mencegah duplikasi objek OSM. Tahap keempat menambahkan `feature_classification` serta empat kolom bounding box.
- `segment_assessments`: riwayat penilaian aksesibilitas per segmen dengan status `pending`, `verified`, `rejected`, atau `outdated`, tanggal observasi wajib, metadata verifikasi, dan `valid_until`.
- `accessibility_reports`: laporan masyarakat dengan kategori awal `blocked_sidewalk`, `damaged_surface`, `missing_ramp`, `dangerous_crossing`, `missing_tactile_paving`, atau `other`, serta status `pending`, `verified`, `rejected`, `resolved`, atau `outdated`. Laporan harus terkait segmen atau memiliki pasangan koordinat yang valid. Tahap kelima menambahkan `public_reference` UUID unik yang diisi otomatis saat laporan dibuat.
- `report_attachments`: metadata lampiran laporan. Tahap kelima memakai tabel ini untuk mencatat foto laporan yang sudah dibersihkan metadatanya dan disimpan di disk privat.

Aturan integritas utama:

- Data OSM dan laporan masyarakat tidak otomatis terverifikasi. Penilaian baru selalu mulai dari status `pending`.
- Laporan masyarakat tidak otomatis membuat penilaian segmen terverifikasi.
- Semua tabel data memakai soft delete. Foreign key memakai `restrictOnDelete` agar induk yang memiliki anak tidak dapat dihapus permanen, sedangkan `verified_by` memakai `nullOnDelete` agar riwayat verifikasi tetap ada saat pengguna dihapus.
- Penilaian `verified` yang melewati `valid_until` dikenali lewat scope `outdated()` dan tidak masuk scope `verified()`.
- Tabel laporan tidak menyimpan nama, email, telepon, alamat IP, atau user agent pelapor.
- Model Eloquent menyediakan cast enum, boolean, decimal, timestamp, array, dan GeoJSON, relasi antarentitas, serta scope status.

Implementasi Tahap 3 tidak menambahkan data lokasi contoh, autentikasi baru, dashboard admin, unggah foto, atau algoritma rute. Dokumentasi lengkap ERD, fungsi tabel, alur verifikasi, dan keterbatasan ada di `docs/ARSITEKTUR-DATA.md`.

## Impor data OpenStreetMap

Tahap keempat menyediakan mekanisme impor lokal dari ekspor JSON Overpass Turbo. Tidak ada request ke Overpass API dari browser, tidak ada pengambilan data setiap kali halaman peta dibuka, dan tidak ada sinkronisasi periodik. Ekspor mentah disimpan di `storage/app/imports/osm/` yang diabaikan Git.

### Mengekspor data pilot

Gunakan template Overpass QL berikut di Overpass Turbo dengan `{{bbox}}` diarahkan ke area pilot kecil Kota Depok, bukan seluruh Indonesia:

```overpassql
[out:json][timeout:60];
(
  way["highway"~"^(footway|pedestrian|steps)$"]({{bbox}});
  way["highway"="path"]["foot"~"^(yes|designated|permissive)$"]({{bbox}});
);
out meta geom;
```

Simpan hasil ekspor sebagai `storage/app/imports/osm/depok-pilot.json`. Berkas tersebut hanya untuk backend dan tidak boleh dipindahkan ke `public/` atau di-commit ke Git.

### Menjalankan impor

```bash
php artisan osm:import storage/app/imports/osm/depok-pilot.json --dry-run
php artisan osm:import storage/app/imports/osm/depok-pilot.json
```

Opsi yang tersedia:

- `--dry-run`: simulasi tanpa mengubah database.
- `--force`: menimpa data OSM yang timestamp sumbernya lebih lama, memulihkan segmen OSM yang soft-deleted, dan mengaktifkan kembali segmen OSM yang dinonaktifkan.
- `--limit=N`: memproses hanya N elemen pertama dari berkas.

Command menampilkan ringkasan `imported`, `updated`, `skipped`, dan `failed`, serta daftar elemen yang dilewati atau gagal beserta indeks, tipe, ID, dan alasannya. Berkas divalidasi untuk path traversal, lokasi di dalam `storage/app/imports`, ekstensi `.json`, ukuran maksimum, tipe MIME, JSON valid, dan struktur `elements` berupa array. Elemen invalid dilewati tanpa menggagalkan seluruh berkas.

### Klasifikasi dan pemetaan

Klasifikasi yang didukung:

| Klasifikasi | Kondisi OSM |
|---|---|
| `sidewalk` | `highway=footway` dan `footway=sidewalk` |
| `crossing` | `highway=footway` dan `footway=crossing` |
| `footway` | `highway=footway` tanpa subtype `sidewalk` atau `crossing` |
| `pedestrian` | `highway=pedestrian` |
| `steps` | `highway=steps` |
| `path` | `highway=path` dengan `foot=yes`, `designated`, atau `permissive` |

Setiap way disimpan sebagai GeoJSON `LineString` dengan `source=osm`, `source_type=way`, `source_id`, `name`, `highway_type`, `feature_classification`, bounding box, seluruh tag asli pada `source_tags`, timestamp OSM pada `source_updated_at`, dan `last_synced_at`. Tag `sidewalk=*`, `sidewalk:left=*`, `sidewalk:right=*`, dan `sidewalk:both=*` adalah metadata jalan dan tidak diubah menjadi geometri trotoar buatan.

Impor bersifat idempoten. Identitas `source`, `source_type`, dan `source_id` yang sama akan memperbarui baris yang sudah ada tanpa duplikasi. Segmen manual (`source=manual`), penilaian, dan laporan tidak ditimpa atau dihapus. Elemen yang tidak ada di berkas tidak dihapus karena sinkronisasi penuh tidak tersedia. Impor juga tidak menyimpulkan jalur aman atau ramah kursi roda, dan tag kosong tidak dianggap berarti fasilitas tidak ada.

### Konfigurasi OSM

| Variabel | Default | Kegunaan |
|---|---|---|
| `OSM_IMPORT_MAX_BYTES` | `10485760` | Ukuran maksimum berkas impor dalam byte. |
| `OSM_IMPORT_CHUNK_SIZE` | `100` | Jumlah elemen per chunk transaksi impor. |
| `OSM_ENDPOINT_DEFAULT_LIMIT` | `500` | Jumlah fitur default pada endpoint GeoJSON. |
| `OSM_ENDPOINT_MAX_LIMIT` | `2000` | Batas maksimum fitur yang dapat diminta dari endpoint. |

Nilai konfigurasi berada di `config/osm.php`.

### Status data produksi

Ekspor OSM nyata kawasan pilot Depok belum tersedia dan belum diimpor ke database lokal atau produksi. Mekanisme impor, endpoint, dan tampilan layer diselesaikan dengan fixture pengujian di `tests/Fixtures/osm/depok-pilot-sample.json`. Setelah ekspor nyata disimpan di `storage/app/imports/osm/`, jalankan `--dry-run` terlebih dahulu, periksa ringkasan, lalu jalankan impor sebenarnya. Jangan mengklaim data fixture sebagai data lapangan atau data produksi.

## Endpoint GeoJSON read-only

Endpoint `GET /api/segments` (nama route `api.segments.index`) menyajikan `FeatureCollection` GeoJSON untuk segmen OSM aktif yang memiliki klasifikasi dan geometri `LineString`.

Parameter query yang didukung:

- `bbox=minLng,minLat,maxLng,maxLat`: memfilter segmen yang bounding box-nya beririsan dengan area permintaan. Nilai harus valid dan dalam rentang koordinat.
- `classification=sidewalk,steps`: memfilter satu atau lebih klasifikasi yang dipisahkan koma.
- `limit`: bilangan bulat positif, default 500 dan maksimum 2000. Nilai di atas maksimum dipotong ke batas maksimum.

Respons memuat properti sumber OSM (`source`, `source_type`, `source_id`, `source_url`), `name`, `highway_type`, `classification`, `classification_label`, `source_updated_at`, `last_synced_at`, `tags` yang sudah difilter, dan `data_status=osm_unverified`. Respons tidak memuat penilaian, laporan, atau PII. Respons kosong tetap berupa `FeatureCollection` valid. Parameter tidak valid menghasilkan 422, sedangkan error database menghasilkan 503 dengan pesan generik tanpa detail SQL.

Atribusi OpenStreetMap, lisensi ODbL 1.0, dan tautan https://www.openstreetmap.org/copyright disertakan pada respons dan halaman peta.

## Peta interaktif

Halaman `/peta` memuat Leaflet 1.9.4 melalui NPM dan memakai ubin raster standar OpenStreetMap. Modul `resources/js/map.js` diimpor secara dinamis dari `resources/js/app.js` hanya ketika elemen peta tersedia, sehingga halaman lain tidak memuat kode Leaflet.

### Konfigurasi

Konfigurasi peta ada di `config/map.php` dan dapat diubah lewat `.env`:

| Variabel | Default | Kegunaan |
|---|---|---|
| `MAP_DEFAULT_LATITUDE` | `-6.405031` | Lintang pusat awal Kota Depok. |
| `MAP_DEFAULT_LONGITUDE` | `106.817308` | Bujur pusat awal Kota Depok. |
| `MAP_DEFAULT_ZOOM` | `12` | Tingkat zoom awal. |
| `MAP_TILE_URL` | `https://tile.openstreetmap.org/{z}/{x}/{y}.png` | URL template ubin raster. |
| `MAP_TILE_ATTRIBUTION` | `&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors` | Atribusi yang ditampilkan di bawah peta. |
| `MAP_TILE_MAX_ZOOM` | `19` | Zoom maksimum peta dan tile layer. |

Saat mengganti penyedia ubin, ubah URL, atribusi, dan zoom maksimum bersama-sama. Atribusi ditampilkan pada strip tetap di bawah kanvas peta dan selalu terlihat, termasuk saat peta sedang memuat atau gagal dimuat.

### Batasan ubin OpenStreetMap untuk production

Layanan `tile.openstreetmap.org` adalah layanan standar OpenStreetMap Foundation yang tunduk pada [Tile Usage Policy](https://operations.openstreetmap.org/policies/tiles). Layanan ini sesuai untuk pengembangan dan penggunaan ringan, bukan untuk layanan production dengan trafik tinggi tanpa pemenuhan kebijakan.

- Gunakan HTTPS dan URL resmi `https://tile.openstreetmap.org/{z}/{x}/{y}.png`.
- Tampilkan atribusi OpenStreetMap contributors secara jelas dan selalu terlihat.
- Hormati HTTP caching bawaan browser. Jangan menambahkan prefetch, bulk download, atau fitur peta offline.
- Jangan memasang `Referrer-Policy` yang menghilangkan header `Referer` ke layanan ubin.
- Untuk production dengan trafik tinggi, gunakan penyedia tile yang mengizinkan kebutuhan Anda atau jalankan server tile sendiri, lalu sesuaikan konfigurasi di atas.

### Privasi lokasi pengguna

- Izin lokasi hanya diminta setelah pengguna menekan tombol `Lokasi saya`.
- Permintaan memakai `navigator.geolocation.getCurrentPosition` satu kali dengan timeout 10 detik.
- Koordinat hanya diproses di browser untuk memusatkan peta dan menampilkan penanda `Lokasi Anda`. Tidak ada request ke server yang mengirim atau menyimpan koordinat.
- Penolakan izin, lokasi tidak tersedia, dan timeout ditangani dengan pesan yang dapat dibaca di area status.
- Tidak ada marker lokasi contoh atau klaim aksesibilitas yang dimuat oleh halaman.

### Layer jalur OSM

- Modul peta mengambil data sekali dari `GET /api/segments?limit=...` saat halaman dimuat, bukan dari Overpass API.
- Geometri `LineString` digambar sebagai garis dengan style per klasifikasi: warna dan pola garis membedakan `sidewalk`, `crossing`, `footway`, `pedestrian`, `steps`, dan `path`. Warna dan pola bukan penilaian aman atau ramah kursi roda.
- Legenda di panel status menampilkan label dan contoh garis setiap klasifikasi, beserta catatan bahwa legenda hanya membedakan jenis objek.
- Garis dapat dipilih dengan klik atau keyboard (Tab lalu Enter atau Spasi). Panel detail menampilkan nama, klasifikasi, tag `highway`, sumber OpenStreetMap dan ID way, waktu perubahan OSM, waktu sinkronisasi, tag relevan, serta daftar informasi yang belum diketahui.
- Panel detail dapat ditutup dengan tombol Tutup atau tombol Escape. Fokus dikembalikan ke garis yang dipilih bila fokus sebelumnya berada di panel detail.
- Data dari OSM dirender sebagai teks menggunakan `textContent`, bukan HTML dari tag OSM. Tooltip tidak menafsirkan tag sebagai markup.
- Status layer terpisah dari status peta dasar: memuat, siap dengan jumlah segmen, kosong bila belum ada data OSM di database, atau gagal dengan tombol `Coba muat layer`. Kegagalan layer tidak menghalangi peta dasar untuk tetap dijelajahi.
- Halaman menjelaskan bahwa data OSM belum diverifikasi RuteRamah, bukan penilaian aksesibilitas, dan tag kosong tidak berarti fasilitas tidak ada. Atribusi data OSM dan lisensi ODbL ditampilkan dengan tautan copyright OpenStreetMap.

### Status peta

- **Memuat:** overlay memuat peta dengan teks status sampai ubin pertama berhasil tampil. Batas waktu 12 detik menampilkan pesan kesalahan bila tidak ada ubin yang selesai dimuat.
- **Siap:** overlay disembunyikan, kontrol peta diaktifkan, dan fokus keyboard dapat masuk ke kanvas peta.
- **Gagal:** overlay kesalahan tampil dengan tombol `Coba muat ulang peta` yang memuat ulang ubin tampilan saat ini. Kegagalan memuat modul JavaScript juga ditangani sebagai status kesalahan, termasuk status layer.

## Pengiriman laporan masyarakat

Tahap kelima menambahkan tombol utama `Laporkan Kondisi Jalur` di `/peta` yang membuka dialog formulir laporan anonim. Modul `resources/js/report-form.js` mengelola dialog, validasi klien, pratinjau foto, konfirmasi buang perubahan, status pengiriman, dan fokus keyboard. Modul `resources/js/map.js` menyediakan mode pemilihan lokasi laporan dengan marker sementara yang dapat digeser serta pemilihan segmen OSM.

### Alur dan pengalaman pengguna

1. Formulir terbuka dalam `<dialog>` modal. Fokus dipindahkan ke judul dialog, latar belakang tidak dapat di-scroll, dan fokus dikembalikan ke tombol pembuka saat dialog ditutup.
2. Lokasi dapat dipilih dengan menekan `Pilih di peta`, memilih segmen OSM di peta, memakai pusat peta, atau menekan `Lokasi Saya`. Saat mode pilih lokasi aktif, dialog ditutup sementara dan bar pilih lokasi muncul di atas peta. Izin GPS hanya diminta setelah tombol `Lokasi Saya` ditekan.
3. Marker laporan sementara dapat digeser dan koordinat ditampilkan di formulir. Memilih segmen OSM mengisi `pedestrian_segment_id` dan titik tengah segmen sebagai koordinat.
4. Kategori diambil dari enum `ReportCategory`. Deskripsi menampilkan penghitung karakter dan validasi 10 sampai 1500 karakter. Tanggal observasi default hari ini dan dibatasi tidak boleh di masa depan.
5. Foto opsional hingga tiga berkas dengan pratinjau, nama, ukuran, dan tombol hapus. Validasi klien memeriksa tipe MIME, ukuran maksimal 5 MB per foto, dan jumlah berkas. Metadata foto dihapus di server sebelum disimpan.
6. Checkbox persetujuan menjelaskan bahwa laporan membantu pemetaan aksesibilitas dan tidak otomatis menjadi verifikasi resmi.
7. Selama pengiriman, tombol kirim dinonaktifkan, label berubah menjadi `Mengirim laporan...`, dan spinner ditampilkan untuk mencegah pengiriman ganda. Error validasi server ditampilkan dekat field terkait. Konfirmasi sukses menampilkan status `Menunggu peninjauan` dan `public_reference` UUID.
8. Menutup dialog yang sudah diisi memunculkan konfirmasi `Buang perubahan laporan?` agar isian dan foto tidak hilang tanpa sengaja.
9. Semua target sentuh utama minimal 44 px, status tidak hanya disampaikan lewat warna, dan dialog dapat digunakan dengan keyboard termasuk Escape untuk keluar dari mode pilih lokasi.

### Konfigurasi laporan

Batas pengiriman laporan ada di `config/reports.php`:

| Kunci | Default | Kegunaan |
|---|---|---|
| `submission.rate_limit_attempts` | `5` | Jumlah pengiriman maksimal per hash IP dalam jendela waktu. Dapat diatur lewat `REPORT_RATE_LIMIT_ATTEMPTS`. |
| `submission.rate_limit_decay_minutes` | `10` | Lama jendela rate limiting dalam menit. Dapat diatur lewat `REPORT_RATE_LIMIT_DECAY_MINUTES`. |
| `description.min` / `description.max` | `10` / `1500` | Batas panjang deskripsi. |
| `photos.max_files` | `3` | Jumlah foto maksimal per laporan. |
| `photos.max_kb` / `photos.max_bytes` | `5120` / `5242880` | Ukuran maksimal per foto (5 MB). |
| `photos.max_dimension` / `photos.max_pixels` | `10000` / `40000000` | Batas dimensi dan jumlah piksel gambar. |
| `photos.allowed_mime_types` | `image/jpeg`, `image/png`, `image/webp` | Format foto yang diterima. |
| `photos.disk` / `photos.directory` | `local` / `report-attachments` | Disk privat dan direktori penyimpanan lampiran. |
| `request.max_bytes` | `18874368` | Batas ukuran request (18 MB) yang diperiksa middleware `LimitReportSubmissionSize`. |

### Backend dan keamanan

- Route `POST /laporan` (`reports.store`) berada di grup `web` dengan CSRF, middleware `LimitReportSubmissionSize`, dan throttle `report-submissions` yang didaftarkan di `AppServiceProvider`.
- `StoreAccessibilityReportRequest` memvalidasi field, koordinat, enum kategori, tanggal, foto, persetujuan, honeypot `website`, dan memeriksa isi gambar dengan `ReportPhotoProcessor::inspect`.
- `AccessibilityReportController` memproses foto di luar transaksi database, lalu menyimpan laporan dan `ReportAttachment` dalam satu transaksi. Bila transaksi gagal, berkas yang sempat ditulis dihapus dan pengguna menerima pesan generik. Laporan selalu dibuat dengan status `ReportStatus::Pending`, `verified_at = null`, dan `verified_by = null`.
- `ReportPhotoProcessor` mencoba Imagick lalu GD bila tersedia, dan selalu memiliki fallback pure-PHP. Fallback menulis ulang JPEG/PNG/WebP untuk membuang metadata kamera, GPS, EXIF, XMP, komentar, dan chunk non-esensial, lalu memeriksa ulang hasilnya. Bila metadata tidak dapat dipastikan hilang atau gambar rusak, proses ditolak (fail closed).
- Berkas disimpan di disk privat `local` dengan nama UUID dan ekstensi yang ditentukan server. Tidak ada URL publik langsung dan tidak ada daftar publik laporan pending.
- Data pribadi pelapor tidak disimpan. IP hanya dipakai sebagai bahan hash HMAC untuk kunci rate limiting. Honeypot menolak bot sederhana tanpa menyimpan berkas. Tidak ada CAPTCHA atau layanan eksternal.

### Pengujian Tahap 5

- `tests/Feature/AccessibilityReportSubmissionTest.php` menguji pengiriman valid, relasi segmen OSM, kategori invalid, deskripsi, koordinat, tanggal, persetujuan, honeypot, unggah foto dan pembersihan metadata, MIME palsu, ukuran dan jumlah foto berlebih, rollback transaksi, kegagalan pemrosesan, rate limiting, keunikan referensi publik, tidak adanya PII, XSS, batas ukuran request, fallback non-JavaScript, dan middleware route.
- `tests/Unit/ReportPhotoProcessorTest.php` menguji pembersihan metadata JPEG/PNG/WebP, validitas hasil, penolakan konten non-gambar atau rusak, dan batas dimensi.
- `tests/Feature/MapPageTest.php` ditambah pengujian markup formulir laporan dan konfigurasi laporan di `/peta`.
- Fixture gambar kecil dengan dan tanpa metadata ada di `tests/Fixtures/reports/`.

Keterbatasan Tahap 5: belum ada dashboard moderator atau fitur verifikasi laporan, belum ada halaman pelacakan status berdasarkan nomor referensi, pemrosesan fallback pure-PHP menolak varian gambar yang tidak dikenali (misalnya animasi), dan lingkungan lokal saat ini tidak mengaktifkan GD/Imagick sehingga jalur pemrosesan yang teruji adalah fallback pure-PHP. Rincian privasi, validasi, dan batasan ada di `docs/ARSITEKTUR-DATA.md`.

## Perintah pengembangan

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run build
php artisan serve
```

Di Windows PowerShell, perintah salin environment dapat ditulis `Copy-Item .env.example .env`. Untuk menjalankan tanpa PostgreSQL, sesuaikan `.env` mengikuti bagian SQLite di atas sebelum menjalankan migrasi.

Contoh alur impor OSM lokal:

```bash
php artisan migrate
php artisan osm:import storage/app/imports/osm/depok-pilot.json --dry-run
php artisan osm:import storage/app/imports/osm/depok-pilot.json
```

Pemeriksaan:

```bash
php artisan migrate:status
php artisan route:list --except-vendor
php artisan test
vendor/bin/pint --test
composer validate --strict --no-check-publish
npm run build
```

Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah saat `php artisan serve` aktif.

## Struktur utama

- `config/map.php`: koordinat awal, zoom, dan konfigurasi tile provider.
- `config/osm.php`: direktori impor, batas ukuran, ukuran chunk, dan batas endpoint OSM.
- `config/reports.php`: batas pengiriman laporan, deskripsi, foto, ukuran request, disk privat, dan rate limiting laporan.
- `app/Http/Controllers/HomeController.php`, `MapController.php`, `SegmentGeoJsonController.php`, dan `AccessibilityReportController.php`: pengendali halaman publik, endpoint GeoJSON read-only, dan pengiriman laporan anonim.
- `app/Http/Requests/StoreAccessibilityReportRequest.php`: validasi server untuk laporan kondisi jalur.
- `app/Http/Middleware/LimitReportSubmissionSize.php`: pembatas ukuran request laporan.
- `app/Providers/AppServiceProvider.php`: pendaftaran rate limiter `report-submissions`.
- `app/Console/Commands/OsmImportCommand.php`: command `osm:import` dengan opsi `--dry-run`, `--force`, dan `--limit`.
- `app/Services/Osm/`: pembaca berkas impor, validator dan importer, hasil impor, klasifikasi, dan filter tag relevan.
- `app/Services/Reports/`: `ReportPhotoProcessor`, hasil foto terproses, dan exception pemrosesan foto.
- `app/Models/`: model `User`, `PedestrianSegment`, `SegmentAssessment`, `AccessibilityReport`, dan `ReportAttachment`.
- `app/Enums/`: enum sumber segmen, jenis elemen sumber, klasifikasi fitur OSM, status penilaian, status laporan, dan kategori laporan.
- `app/Casts/GeoJson.php`: cast dan validasi geometri GeoJSON.
- `database/migrations/`: migration bawaan Laravel, empat migration Tahap 3, migration metadata OSM Tahap 4, dan migration `public_reference` Tahap 5.
- `routes/web.php` dan `routes/api.php`: route halaman publik, route pengiriman laporan ber-CSRF, dan route API read-only.
- `resources/views/layouts/app.blade.php`: kerangka dokumen, skip link, dan landmark utama.
- `resources/views/components/`: header, footer, brand mark, tombol tautan, dan ikon atribut.
- `resources/views/pages/`: halaman beranda dan halaman peta interaktif dengan layer OSM, legenda, panel detail, serta dialog formulir laporan.
- `resources/css/app.css`: token desain Tailwind CSS, font lokal, aturan fokus, penyesuaian tampilan peta, dialog laporan, honeypot, dan marker laporan.
- `resources/js/app.js`: kontrol menu navigasi mobile dan pemuat modul peta serta formulir laporan.
- `resources/js/map.js`: inisialisasi Leaflet, kontrol peta, status muat/galat, geolocation, pengambilan layer GeoJSON, interaksi garis, panel detail, dan mode pemilihan lokasi laporan.
- `resources/js/report-form.js`: dialog laporan, pemilihan lokasi, validasi klien, pratinjau foto, konfirmasi buang perubahan, pengiriman, dan pengelolaan fokus.
- `storage/app/imports/osm/`: lokasi berkas ekspor mentah lokal yang diabaikan Git.
- `storage/app/private/report-attachments/`: lokasi lampiran laporan yang sudah dibersihkan metadatanya dan diabaikan Git.
- `tests/Fixtures/osm/` dan `tests/Fixtures/reports/`: fixture JSON OSM dan gambar pengujian, bukan data produksi.
- `tests/Feature/PublicPagesTest.php` dan `MapPageTest.php`: pengujian halaman publik, konfigurasi peta, layer, legenda, panel detail, kontrol, dan formulir laporan.
- `tests/Feature/DatabaseSchemaTest.php` dan `AccessibilityModelsTest.php`: pengujian skema database, relasi, scope, dan integritas data Tahap 3.
- `tests/Unit/OsmFeatureClassifierTest.php`, `tests/Feature/OsmImportTest.php`, dan `tests/Feature/SegmentGeoJsonEndpointTest.php`: pengujian klasifikasi, impor idempoten, validasi berkas, preservasi data, dan endpoint GeoJSON Tahap 4.
- `tests/Feature/AccessibilityReportSubmissionTest.php` dan `tests/Unit/ReportPhotoProcessorTest.php`: pengujian pengiriman laporan anonim, validasi, privasi foto, keamanan, rollback, rate limiting, dan referensi publik Tahap 5.
- `docs/ARSITEKTUR-DATA.md`: ERD, fungsi tabel, alur verifikasi, alur impor OSM, format berkas, pemetaan tag, endpoint, alur dan keamanan laporan Tahap 5, strategi migrasi, serta keterbatasan data.
- `DESIGN.md`: arah visual, palet, tipografi, alasan keputusan desain, aturan tampilan layer peta, dan desain dialog laporan.

## Tahap berikutnya

1. Siapkan ekspor OSM nyata untuk area pilot kecil Depok, jalankan `--dry-run`, tinjau hasilnya, lalu impor dan verifikasi tampilan layer tanpa mengklaim data sebagai penilaian aksesibilitas.
2. Siapkan PostgreSQL dan PostGIS, uji migration pada database PostgreSQL nyata, lalu siapkan pemindahan data terkontrol dari SQLite dan peningkatan kolom geometri spasial bila diperlukan.
3. Bangun lapisan data aksesibilitas di atas peta dengan hanya menampilkan penilaian berstatus terverifikasi dan menandai data kedaluwarsa.
4. Rancang dashboard moderator dan alur verifikasi laporan masyarakat, termasuk peninjauan foto privat, audit keputusan, dan kebijakan tindak lanjut berdasarkan `public_reference`.
5. Tambahkan filter kebutuhan mobilitas dan pencarian jalur hanya setelah kualitas data mencukupi.
