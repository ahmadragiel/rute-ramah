# Arsitektur Data RuteRamah

## Ruang lingkup Tahap 3 sampai Tahap 5

Tahap 3 menambahkan fondasi database untuk jalur pedestrian, penilaian aksesibilitas, laporan masyarakat, dan metadata lampiran laporan. Tahap 4 menambahkan metadata klasifikasi dan bounding box OSM pada `pedestrian_segments`, command impor lokal `osm:import`, endpoint read-only `GET /api/segments` berformat GeoJSON, serta layer jalur OSM di halaman `/peta`. Tahap 5 menambahkan pengiriman laporan kondisi jalur pedestrian secara anonim melalui formulir di `/peta`, kolom referensi publik `public_reference`, serta penyimpanan foto laporan yang sudah dibersihkan metadatanya di penyimpanan privat.

Tahap 5 belum mengimpor ekspor OSM nyata ke database produksi, belum membuat data lokasi contoh sebagai data kenyataan, belum membuat penilaian aksesibilitas otomatis, belum membuat rekomendasi rute, belum menyediakan dashboard moderator atau fitur verifikasi laporan, dan belum mengaktifkan query spasial PostGIS. Laporan masyarakat yang dikirim berstatus `pending` dan tidak ditampilkan di peta atau endpoint publik. Fixture pengujian hanya dipakai oleh test suite dan tidak dianggap sebagai data produksi.

Skema dirancang agar dapat dijalankan pada SQLite untuk pengembangan lokal dan PostgreSQL untuk target production. Kedua database memakai migration Laravel yang sama tanpa tipe khusus PostGIS.

## Prinsip integritas data

- **Sumber dan penilaian dipisahkan.** Baris pada `pedestrian_segments` hanya menyimpan objek jalur beserta metadata sumbernya. Status aksesibilitas tidak disimpan di tabel segmen.
- **Data OSM tidak otomatis terverifikasi.** Segmen dengan `source = osm` tidak membuat penilaian apa pun. Penilaian baru selalu dimulai dari `pending` sampai ada verifikasi manusia. Data OSM juga tidak otomatis dinilai aman atau ramah kursi roda.
- **Laporan masyarakat tidak otomatis menjadi penilaian.** Laporan pada `accessibility_reports` berdiri sendiri dan tidak membuat atau mengubah baris `segment_assessments`.
- **Observasi wajib dicatat.** `segment_assessments.observed_at` dan `accessibility_reports.observed_at` tidak boleh kosong.
- **Verifikasi dapat diaudit.** Status `verified` wajib disertai `verified_at`. Jika moderator tersedia, `verified_by` merujuk ke tabel `users`. Penghapusan pengguna akan mengosongkan `verified_by` tanpa menghapus riwayat verifikasi.
- **Riwayat tidak ditimpa.** Penilaian baru untuk segmen yang sama ditambahkan sebagai baris baru. Semua tabel data memakai soft delete (`deleted_at`), sedangkan foreign key memakai `restrictOnDelete` agar penghapusan permanen induk yang masih memiliki anak ditolak database.
- **Data kedaluwarsa dapat dikenali.** Penilaian `verified` yang melewati `valid_until` tetap tersimpan sebagai riwayat, tetapi tidak masuk scope `verified` dan masuk scope `outdated`.
- **Duplikasi OSM dicegah.** Kombinasi `source`, `source_type`, dan `source_id` memiliki unique index. Model juga menolak segmen OSM yang tidak memiliki `source_type` dan `source_id`.
- **Privasi dijaga.** Tabel laporan tidak memiliki kolom nama, email, telepon, alamat IP, atau user agent pelapor. Yang disimpan hanya kategori, deskripsi, waktu observasi, keterkaitan segmen atau koordinat, dan metadata verifikasi.
- **Tags kosong bukan bukti ketiadaan fasilitas.** Tag OSM yang tidak tercatat ditampilkan sebagai belum diketahui, bukan sebagai fasilitas yang tidak ada.
- **Metadata jalan tidak diubah menjadi geometri.** Tag `sidewalk=*`, `sidewalk:left=*`, `sidewalk:right=*`, dan `sidewalk:both=*` pada jalan tetap menjadi metadata jalan. Impor tidak membuat geometri trotoar buatan dari tag tersebut.

## ERD

```mermaid
erDiagram
    users ||--o{ segment_assessments : "verified_by (nullable)"
    users ||--o{ accessibility_reports : "verified_by (nullable)"
    pedestrian_segments ||--o{ segment_assessments : "memiliki riwayat penilaian"
    pedestrian_segments ||--o{ accessibility_reports : "memiliki laporan (nullable)"
    accessibility_reports ||--o{ report_attachments : "memiliki metadata lampiran"

    users {
        bigint id PK
        string name
        string email UK
    }

    pedestrian_segments {
        bigint id PK
        string source
        string source_type
        string source_id
        string name
        string highway_type
        string feature_classification
        jsonb geometry_geojson
        decimal bbox_min_lng
        decimal bbox_min_lat
        decimal bbox_max_lng
        decimal bbox_max_lat
        jsonb source_tags
        timestamp source_updated_at
        timestamp last_synced_at
        boolean is_active
        timestamp deleted_at
    }

    segment_assessments {
        bigint id PK
        bigint pedestrian_segment_id FK
        boolean sidewalk_presence
        string surface_type
        decimal width_cm
        decimal incline_percent
        boolean curb_ramp
        boolean tactile_paving
        string obstruction_status
        string crossing_type
        text notes
        string source
        timestamp observed_at
        string status
        timestamp verified_at
        bigint verified_by FK
        timestamp valid_until
        timestamp deleted_at
    }

    accessibility_reports {
        bigint id PK
        bigint pedestrian_segment_id FK
        decimal latitude
        decimal longitude
        string category
        text description
        timestamp observed_at
        string status
        timestamp verified_at
        bigint verified_by FK
        timestamp deleted_at
    }

    report_attachments {
        bigint id PK
        bigint accessibility_report_id FK
        string file_path
        string mime_type
        bigint file_size
        text alt_text
        timestamp deleted_at
    }
```

## Fungsi tabel

### `pedestrian_segments`

Menyimpan satu objek jalur pedestrian dari sumber tertentu. Geometri sementara disimpan sebagai GeoJSON pada `geometry_geojson` agar kompatibel dengan SQLite dan PostgreSQL.

| Kolom | Tipe logis | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Primary key. |
| `source` | enum `osm`, `manual` | tidak | Asal segmen. |
| `source_type` | enum `node`, `way`, `relation` | ya | Jenis elemen sumber, wajib untuk OSM. |
| `source_id` | varchar(64) | ya | ID elemen sumber, wajib untuk OSM. |
| `name` | varchar(255) | ya | Nama jalur bila tersedia di sumber. |
| `highway_type` | varchar(50) | ya | Nilai `highway` atau jenis jalur, misalnya `footway`. |
| `feature_classification` | varchar(32) | ya | Klasifikasi OSM hasil impor: `sidewalk`, `crossing`, `footway`, `pedestrian`, `steps`, atau `path`. Null untuk segmen manual atau data lama. |
| `geometry_geojson` | jsonb | tidak | Geometri GeoJSON tervalidasi. Untuk impor OSM berupa `LineString`. |
| `bbox_min_lng` | decimal(10,7) | ya | Bujur minimum bounding box geometri, dihitung saat impor. |
| `bbox_min_lat` | decimal(9,7) | ya | Lintang minimum bounding box geometri, dihitung saat impor. |
| `bbox_max_lng` | decimal(10,7) | ya | Bujur maksimum bounding box geometri, dihitung saat impor. |
| `bbox_max_lat` | decimal(9,7) | ya | Lintang maksimum bounding box geometri, dihitung saat impor. |
| `source_tags` | jsonb | ya | Tag asli sumber. Untuk impor OSM, seluruh tag elemen disimpan sebagai pasangan kunci dan nilai teks. |
| `source_updated_at` | timestamp | ya | Waktu perubahan terakhir di sumber. Untuk OSM berasal dari `timestamp` elemen. |
| `last_synced_at` | timestamp | ya | Waktu sinkronisasi terakhir. |
| `is_active` | boolean | tidak | Default `true`; menandai segmen masih aktif tanpa menghapus riwayat. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |
| `deleted_at` | timestamp | ya | Soft delete. |

Constraint dan index:

- Unique `pedestrian_segments_source_unique` pada (`source`, `source_type`, `source_id`). Karena nilai `NULL` dianggap berbeda oleh unique index SQLite dan PostgreSQL, segmen manual tanpa identitas sumber dapat dibuat lebih dari sekali, sedangkan identitas OSM yang lengkap tidak dapat diduplikasi.
- Index (`is_active`, `highway_type`) untuk penyaringan segmen aktif.
- Index `pedestrian_segments_osm_classification_index` pada (`is_active`, `source`, `feature_classification`) untuk endpoint read-only.
- Model `PedestrianSegment` menolak penyimpanan OSM tanpa `source_type` dan `source_id`. Impor OSM memperbarui baris yang sudah ada berdasarkan identitas sumber, bukan membuat baris kedua.
- Kolom bounding box dipakai untuk filter rentang `bbox` yang portabel di SQLite dan PostgreSQL. Kolom ini bukan tipe geometri PostGIS dan belum memiliki index spasial.

### `segment_assessments`

Menyimpan riwayat penilaian kondisi aksesibilitas untuk satu segmen. Satu segmen dapat memiliki banyak penilaian.

| Kolom | Tipe logis | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Primary key. |
| `pedestrian_segment_id` | bigint unsigned | tidak | FK ke `pedestrian_segments.id`, `restrictOnDelete`. |
| `sidewalk_presence` | boolean | ya | Ada atau tidaknya trotoar. |
| `surface_type` | varchar(50) | ya | Jenis permukaan, misalnya beton atau paving. |
| `width_cm` | decimal(6,1) | ya | Lebar efektif dalam sentimeter. |
| `incline_percent` | decimal(5,2) | ya | Kemiringan dalam persen. |
| `curb_ramp` | boolean | ya | Ketersediaan ramp trotoar. |
| `tactile_paving` | boolean | ya | Ketersediaan ubin pemandu. |
| `obstruction_status` | varchar(50) | ya | Status hambatan, misalnya `clear` atau `blocked`. |
| `crossing_type` | varchar(50) | ya | Jenis penyeberangan bila relevan. |
| `notes` | text | ya | Catatan survei. |
| `source` | varchar(50) | tidak | Metode atau asal penilaian, misalnya `field_survey`. |
| `observed_at` | timestamp | tidak | Waktu observasi lapangan. |
| `status` | enum | tidak | `pending`, `verified`, `rejected`, `outdated`; default `pending`. |
| `verified_at` | timestamp | ya | Waktu verifikasi, wajib saat status `verified`. |
| `verified_by` | bigint unsigned | ya | FK ke `users.id`, `nullOnDelete`. |
| `valid_until` | timestamp | ya | Batas masa berlaku penilaian. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |
| `deleted_at` | timestamp | ya | Soft delete. |

Constraint dan index:

- FK `pedestrian_segment_id` dan `verified_by`.
- Index (`pedestrian_segment_id`, `status`), (`status`, `valid_until`), dan `verified_by`.
- Model mewajibkan `verified_at` saat status `verified`.
- Scope `verified` mensyaratkan status `verified`, `verified_at` terisi, dan `valid_until` kosong atau masih di masa depan.
- Scope `outdated` mencakup status `outdated` serta status `verified` yang `valid_until`-nya sudah lewat.

### `accessibility_reports`

Menyimpan laporan masyarakat tentang hambatan atau kondisi aksesibilitas. Laporan dapat dikaitkan ke segmen, ke koordinat, atau keduanya.

| Kolom | Tipe logis | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Primary key. |
| `public_reference` | uuid | ya | Referensi publik unik untuk laporan yang dikirim dari `/peta`. Diisi otomatis oleh model saat laporan dibuat; nullable untuk kompatibilitas baris lama dan pengujian skema. |
| `pedestrian_segment_id` | bigint unsigned | ya | FK ke `pedestrian_segments.id`, `restrictOnDelete`. |
| `latitude` | decimal(10,7) | ya | Lintang antara -90 dan 90. |
| `longitude` | decimal(10,7) | ya | Bujur antara -180 dan 180. |
| `category` | enum | tidak | Kategori laporan. |
| `description` | text | tidak | Deskripsi laporan. |
| `observed_at` | timestamp | tidak | Waktu kejadian atau observasi. |
| `status` | enum | tidak | `pending`, `verified`, `rejected`, `resolved`, `outdated`; default `pending`. |
| `verified_at` | timestamp | ya | Waktu verifikasi, wajib saat status `verified`. |
| `verified_by` | bigint unsigned | ya | FK ke `users.id`, `nullOnDelete`. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |
| `deleted_at` | timestamp | ya | Soft delete. |

Constraint dan index:

- FK `pedestrian_segment_id` dan `verified_by`.
- Unique index pada `public_reference`.
- Index (`pedestrian_segment_id`, `status`), (`status`, `category`), (`latitude`, `longitude`), dan `verified_by`. Index koordinat ini adalah index B-tree biasa, bukan index spasial.
- Model mewajibkan minimal salah satu dari `pedestrian_segment_id` atau pasangan koordinat.
- `latitude` dan `longitude` harus diisi bersama, berupa angka, dan berada dalam rentang geografis yang benar.
- Status `verified` wajib memiliki `verified_at`.

### `report_attachments`

Menyimpan metadata lampiran laporan. Tahap 5 mulai menyimpan foto laporan yang sudah diproses ulang untuk menghapus metadata kamera dan GPS. Berkas ditempatkan di disk privat `local` (`storage/app/private/report-attachments/YYYY/MM/`) dengan nama UUID acak, bukan nama asli dari pengunggah. Tidak ada URL publik langsung ke berkas lampiran dan tidak ada endpoint publik untuk mengunduh atau menampilkan lampiran laporan yang belum ditinjau.

| Kolom | Tipe logis | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Primary key. |
| `accessibility_report_id` | bigint unsigned | tidak | FK ke `accessibility_reports.id`, `restrictOnDelete`. |
| `file_path` | varchar(255) | tidak | Lokasi relatif berkas di penyimpanan aplikasi. |
| `mime_type` | varchar(100) | ya | Jenis MIME berkas. |
| `file_size` | bigint unsigned | ya | Ukuran berkas dalam byte. |
| `alt_text` | text | ya | Teks alternatif untuk aksesibilitas. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |
| `deleted_at` | timestamp | ya | Soft delete. |

Constraint dan index:

- FK `accessibility_report_id` dengan `restrictOnDelete`.
- Index pada `accessibility_report_id`.

## Enum

Enum PHP berada di `app/Enums/` dan di-cast oleh model. Kolom database memakai `enum` Laravel yang diterjemahkan menjadi `varchar` dengan check constraint pada SQLite dan PostgreSQL, kecuali `feature_classification` yang disimpan sebagai varchar dan divalidasi melalui enum aplikasi saat impor serta pembacaan.

| Enum | Nilai |
|---|---|
| `SegmentSource` | `osm`, `manual` |
| `SourceElementType` | `node`, `way`, `relation` |
| `OsmFeatureClassification` | `sidewalk`, `crossing`, `footway`, `pedestrian`, `steps`, `path` |
| `AssessmentStatus` | `pending`, `verified`, `rejected`, `outdated` |
| `ReportStatus` | `pending`, `verified`, `rejected`, `resolved`, `outdated` |
| `ReportCategory` | `blocked_sidewalk`, `damaged_surface`, `missing_ramp`, `dangerous_crossing`, `missing_tactile_paving`, `other` |

## Relasi Eloquent

- `PedestrianSegment` memiliki banyak `SegmentAssessment` melalui `assessments()`.
- `PedestrianSegment` memiliki banyak `AccessibilityReport` melalui `accessibilityReports()`.
- `SegmentAssessment` dimiliki oleh `PedestrianSegment` melalui `pedestrianSegment()` dan memiliki relasi opsional `verifiedBy()` ke `User`.
- `AccessibilityReport` dimiliki oleh `PedestrianSegment` melalui `pedestrianSegment()`, memiliki banyak `ReportAttachment` melalui `attachments()`, dan memiliki relasi opsional `verifiedBy()` ke `User`.
- `ReportAttachment` dimiliki oleh `AccessibilityReport` melalui `accessibilityReport()`.
- `User` memiliki `verifiedAssessments()` dan `verifiedAccessibilityReports()`.

## Query scope

| Model | Scope | Perilaku |
|---|---|---|
| `PedestrianSegment` | `active()` | `is_active = true`. |
| `SegmentAssessment` | `pending()` | Status `pending`. |
| `SegmentAssessment` | `verified()` | Status `verified`, `verified_at` terisi, dan belum melewati `valid_until`. |
| `SegmentAssessment` | `rejected()` | Status `rejected`. |
| `SegmentAssessment` | `outdated()` | Status `outdated` atau status `verified` yang sudah melewati `valid_until`. |
| `AccessibilityReport` | `pending()`, `verified()`, `rejected()`, `resolved()`, `outdated()` | Sesuai status masing-masing; `verified()` juga mensyaratkan `verified_at` terisi. |

`SegmentAssessment::isCurrentlyVerified()` memberi jawaban setara dengan scope `verified()` untuk satu model.

## Alur verifikasi

### Segmen dan penilaian

1. Segmen OSM atau manual dibuat atau disinkronkan. Metadata sumber dicatat, `is_active` dapat diubah, dan tidak ada penilaian terverifikasi yang dibuat otomatis.
2. Penilaian baru dicatat dengan `observed_at`, `source`, dan status awal `pending`.
3. Moderator meninjau penilaian:
   - `verified` disertai `verified_at`, `verified_by` bila tersedia, dan `valid_until` bila ada masa berlaku.
   - `rejected` bila tidak sesuai atau tidak dapat dipertanggungjawabkan.
   - `outdated` bila sudah tidak berlaku, atau dibiarkan terdeteksi lewat `valid_until` yang lewat.
4. Penilaian baru ditambahkan sebagai baris baru. Penilaian lama tetap tersimpan untuk histori dan tidak dihapus permanen.
5. Tampilan publik nantinya hanya boleh membaca penilaian melalui scope `verified()` dan menandai data kedaluwarsa sebagai tidak terverifikasi.

### Laporan masyarakat

1. Laporan dibuat dengan status `pending`, `observed_at`, kategori, deskripsi, dan minimal segmen atau koordinat. Pengiriman anonim Tahap 5 selalu memakai status `pending`, `verified_at = null`, dan `verified_by = null`.
2. Moderator dapat mengubah status menjadi `verified`, `rejected`, `resolved`, atau `outdated` dengan `verified_at` dan `verified_by` bila relevan. Dashboard dan endpoint perubahan status belum dibuat pada Tahap 5.
3. Laporan yang sudah `verified` atau `resolved` tidak otomatis membuat penilaian segmen. Perubahan kondisi jalur tetap harus dicatat sebagai penilaian terpisah setelah observasi.
4. Foto laporan opsional diproses ulang untuk menghapus metadata, disimpan secara privat, dan dicatat sebagai baris `report_attachments` dalam transaksi yang sama dengan laporan. Bila penyimpanan laporan atau lampiran gagal, transaksi di-rollback dan berkas yang sempat ditulis dihapus.

## Pengiriman laporan masyarakat Tahap 5

### Alur pengiriman

1. Pengguna menekan tombol utama `Laporkan Kondisi Jalur` di `/peta`. Formulir terbuka dalam dialog modal yang dapat digunakan dengan keyboard dan pembaca layar.
2. Lokasi laporan dipilih dengan salah satu cara: menandai titik di peta, memilih segmen OSM aktif di peta, memakai pusat peta, atau menekan tombol `Lokasi Saya`. Marker laporan sementara dapat digeser dan koordinatnya ditampilkan di formulir. Izin GPS tidak diminta otomatis.
3. Pengguna memilih kategori dari enum `ReportCategory`, menulis deskripsi, mengisi tanggal observasi yang default-nya hari ini dan tidak boleh di masa depan, menambahkan hingga tiga foto opsional dengan pratinjau dan tombol hapus, lalu mencentang persetujuan bahwa laporan membantu pemetaan aksesibilitas dan tidak otomatis menjadi verifikasi resmi.
4. Formulir dikirim ke `POST /laporan` (nama route `reports.store`) melalui `fetch` dengan CSRF token dan `Accept: application/json`. Tanpa JavaScript, pengiriman form tetap ditangani server dan diarahkan kembali ke `/peta` dengan flash konfirmasi.
5. Controller `AccessibilityReportController` memvalidasi melalui `StoreAccessibilityReportRequest`, memproses foto, lalu menyimpan laporan dan lampiran dalam satu transaksi database. Respons sukses berisi `public_reference` UUID, status `pending`, label status, dan jumlah lampiran. Pengguna melihat panel konfirmasi dengan nomor referensi tersebut.

### Validasi dan batas

- `pedestrian_segment_id` opsional, tetapi bila diisi harus menunjuk segmen yang ada, aktif, dan belum dihapus.
- `latitude` dan `longitude` harus diisi bersama, berupa angka dalam rentang -90 sampai 90 dan -180 sampai 180, dan minimal salah satu dari segmen atau pasangan koordinat wajib tersedia.
- `category` wajib salah satu nilai enum `ReportCategory`: `blocked_sidewalk`, `damaged_surface`, `missing_ramp`, `dangerous_crossing`, `missing_tactile_paving`, atau `other`.
- `description` wajib berupa teks dengan panjang 10 sampai 1500 karakter setelah spasi awal dan akhir dipangkas. Deskripsi disimpan sebagai teks biasa dan dirender dengan escaping Blade atau `textContent`, sehingga markup tidak dieksekusi.
- `observed_at` wajib berformat `Y-m-d` dan tidak boleh melebihi tanggal hari ini menurut timezone aplikasi (`UTC`).
- `photos` opsional, maksimal 3 berkas, masing-masing maksimal 5 MB, dan hanya JPEG, PNG, atau WebP. Tipe MIME dideteksi ulang dari isi berkas dengan `finfo` dan `getimagesize`, bukan hanya dari ekstensi atau header klien.
- `consent` wajib diterima.
- Konfigurasi batas ada di `config/reports.php`: jumlah dan durasi rate limit, batas deskripsi, jumlah dan ukuran foto, dimensi maksimum gambar (10000 px dan 40 megapiksel), disk privat, direktori, serta batas ukuran request 18 MB melalui middleware `LimitReportSubmissionSize`.

### Privasi dan penyimpanan foto

- Tabel `accessibility_reports` dan `report_attachments` tidak menyimpan nama, email, nomor telepon, alamat IP, atau user agent pelapor. IP hanya dipakai sebagai bahan hash HMAC untuk kunci rate limiting di cache, tidak disimpan ke tabel laporan.
- Foto asli tidak pernah disimpan. `ReportPhotoProcessor` memeriksa isi gambar, lalu memproses ulang gambar agar metadata dihapus. Bila ekstensi Imagick atau GD tersedia, keduanya dipakai lebih dulu. Bila tidak tersedia, fallback pure-PHP menulis ulang struktur JPEG, PNG, atau WebP dengan membuang segmen metadata (APP/COM/EXIF/GPS/XMP, chunk PNG non-esensial, chunk WebP EXIF/XMP/ICCP) dan menolak gambar animasi atau struktur yang tidak dikenali.
- Setelah diproses, hasil diperiksa ulang: tipe dan dimensi harus sama dengan gambar asli, berkas harus tetap dapat dibaca sebagai gambar, dan metadata harus terverifikasi tidak tersisa. Bila verifikasi gagal, upload ditolak dan tidak ada laporan atau berkas yang disimpan (fail closed).
- Nama berkas disusun dari UUID dan ekstensi yang ditentukan server, disimpan di disk privat `local`, dan tidak pernah memakai nama berkas dari pengguna. Path tidak dapat keluar dari direktori `report-attachments`.
- Foto tidak ditampilkan ke publik pada Tahap 5 dan tidak memiliki URL publik langsung.

### Anti-spam dan keamanan

- Route `POST /laporan` berada di grup middleware `web` sehingga dilindungi CSRF token.
- Rate limiter `report-submissions` di `AppServiceProvider` membatasi 5 pengiriman per 10 menit per hash IP (dapat diatur lewat `REPORT_RATE_LIMIT_ATTEMPTS` dan `REPORT_RATE_LIMIT_DECAY_MINUTES`), dengan respons 429 yang aman untuk JSON maupun HTML.
- Formulir memiliki field honeypot `website` yang tersembunyi dari pengguna dan wajib kosong. Bila terisi, permintaan ditolak tanpa membuat laporan atau menyimpan berkas.
- Ukuran request dibatasi sebelum validasi dan pemrosesan gambar. Dimensi dan jumlah piksel gambar juga dibatasi untuk mengurangi risiko decompression bomb.
- Tidak ada CAPTCHA atau layanan eksternal yang dipakai.
- Semua pesan error validasi dikembalikan dekat field terkait; error server tak terduga dibalas pesan generik dan dicatat tanpa detail sensitif ke pengguna.

### Status dan verifikasi

- Semua laporan yang dikirim lewat formulir selalu dimulai sebagai `pending` dengan `verified_at = null` dan `verified_by = null`.
- Pengiriman laporan tidak membuat `SegmentAssessment`, tidak mengubah `pedestrian_segments`, dan tidak mengubah status laporan lain.
- Tidak ada endpoint publik untuk mengubah status laporan dan tidak ada daftar publik seluruh laporan. Laporan `pending` tidak ditampilkan di peta atau endpoint `/api/segments` sebagai data terverifikasi.
- Verifikasi dan moderasi laporan adalah pekerjaan tahap berikutnya dan belum tersedia.

### Keterbatasan Tahap 5

- Formulir laporan membutuhkan JavaScript untuk pemilihan lokasi di peta dan pratinjau foto. Tanpa JavaScript, pengiriman form tetap dapat diproses server bila koordinat diisi, tetapi pengalaman memilih lokasi dan foto terbatas.
- Pemrosesan foto fallback pure-PHP membuang metadata pada struktur JPEG, PNG, dan WebP standar, tetapi belum menangani varian kompleks seperti JPEG progresif dengan penanda tak terduga, PNG animasi (APNG), atau WebP animasi. Varian yang tidak dapat diproses ditolak dengan aman, bukan disimpan.
- Belum ada pemindaian antivirus atau deteksi konten gambar. Validasi mengandalkan pemeriksaan tipe, struktur gambar, batas ukuran, dan penulisan ulang gambar.
- Belum ada dashboard moderator, notifikasi tindak lanjut, atau mekanisme bagi pelapor untuk mengecek status berdasarkan `public_reference`.
- Rate limiting berbasis IP dan honeypot mengurangi spam otomatis sederhana, tetapi belum menggantikan moderasi manusia.
- Lingkungan pengembangan saat ini tidak mengaktifkan ekstensi GD maupun Imagick, sehingga jalur pemrosesan yang teruji adalah fallback pure-PHP. Jalur GD/Imagick sudah disiapkan dan diverifikasi bila ekstensinya tersedia.

## Integrasi OpenStreetMap Tahap 4

### Cakupan dan batasan

- Cakupan pilot adalah area kecil Kota Depok, bukan seluruh Indonesia.
- Objek yang diimpor hanya elemen `way` dengan `highway=footway`, `highway=pedestrian`, `highway=steps`, atau `highway=path` yang memiliki `foot=yes`, `foot=designated`, atau `foot=permissive`.
- Ekspor diambil manual dari Overpass Turbo dan disimpan sebagai berkas JSON lokal di `storage/app/imports/osm/` di luar Git. Browser tidak pernah memanggil Overpass API, dan halaman peta tidak mengambil data langsung dari Overpass.
- Tidak ada sinkronisasi periodik atau penjadwalan otomatis. Impor hanya berjalan ketika command `osm:import` dijalankan.
- Data OSM adalah data komunitas yang belum diverifikasi RuteRamah. Impor tidak menyimpulkan bahwa footway atau path otomatis ramah kursi roda, tidak menyimpulkan bahwa `footway=sidewalk` otomatis baik, dan tidak menganggap tag yang kosong berarti fasilitas tidak ada.
- Tag `sidewalk=*`, `sidewalk:left=*`, `sidewalk:right=*`, dan `sidewalk:both=*` pada jalan tetap disimpan sebagai metadata jalan pada objek jalan bila objek tersebut masuk cakupan. Tag tersebut tidak diubah menjadi geometri trotoar buatan.
- Data OSM produksi belum diimpor ke database lokal maupun produksi. Fixture di `tests/Fixtures/osm/` hanya untuk pengujian otomatis.

### Template Overpass QL

Gunakan template berikut di Overpass Turbo dengan `{{bbox}}` diarahkan ke area pilot kecil Kota Depok:

```overpassql
[out:json][timeout:60];
(
  way["highway"~"^(footway|pedestrian|steps)$"]({{bbox}});
  way["highway"="path"]["foot"~"^(yes|designated|permissive)$"]({{bbox}});
);
out meta geom;
```

`out meta geom` menghasilkan metadata elemen termasuk `type`, `id`, `timestamp`, `tags`, dan `geometry`. Simpan hasil ekspor JSON ke `storage/app/imports/osm/depok-pilot.json`. Berkas tersebut diabaikan Git dan hanya boleh dibaca oleh backend.

### Format file ekspor

Berkas impor adalah objek JSON dengan properti `elements` berupa array. Setiap elemen way yang valid memiliki bentuk berikut:

```json
{
  "type": "way",
  "id": 900001,
  "timestamp": "2026-12-01T08:00:00Z",
  "tags": {
    "highway": "footway",
    "footway": "sidewalk",
    "name": "Trotoar Uji A"
  },
  "geometry": [
    { "lat": -6.4050, "lon": 106.8170 },
    { "lat": -6.4055, "lon": 106.8175 }
  ]
}
```

Validasi berkas yang dilakukan `OsmImportFileReader`:

- Path harus berada di dalam `storage/app/imports`, berekstensi `.json`, tidak mengandung path traversal, dan berkas harus ada.
- Ukuran berkas tidak boleh kosong dan tidak boleh melebihi `OSM_IMPORT_MAX_BYTES` (default 10 MB).
- Tipe MIME harus salah satu tipe JSON atau teks yang diizinkan.
- Isi harus JSON valid dengan properti `elements` berupa array.
- Setiap elemen divalidasi terpisah: `type` harus `way`, `id` bilangan bulat positif, `tags` objek dengan nilai teks, `timestamp` berformat ISO 8601, `geometry` minimal dua titik `{lat, lon}` numerik dalam rentang koordinat, dan geometri memiliki variasi titik.

Elemen yang tidak valid tidak menggagalkan seluruh berkas. Elemen tersebut dilewati dan alasannya dicatat pada ringkasan impor.

### Alur impor

1. Ekspor JSON Overpass Turbo untuk area pilot disimpan di `storage/app/imports/osm/depok-pilot.json`.
2. Jalankan simulasi untuk memeriksa hasil tanpa menulis database:

   ```bash
   php artisan osm:import storage/app/imports/osm/depok-pilot.json --dry-run
   ```

3. Jalankan impor sebenarnya:

   ```bash
   php artisan osm:import storage/app/imports/osm/depok-pilot.json
   ```

4. Command menampilkan ringkasan `imported`, `updated`, `skipped`, dan `failed`, beserta daftar elemen yang dilewati atau gagal dengan indeks, tipe, ID, dan alasan.
5. Elemen diproses per chunk sesuai `OSM_IMPORT_CHUNK_SIZE` (default 100). Setiap chunk dibungkus transaksi database, dan kegagalan satu elemen dicatat tanpa menghentikan elemen lain. Error tak terduga dicatat ke log aplikasi dengan alasan generik pada ringkasan.
6. Opsi command:
   - `--dry-run`: menghitung hasil tanpa menulis ke database.
   - `--force`: menimpa data OSM yang timestamp sumbernya lebih lama, memulihkan segmen OSM yang soft-deleted, dan mengaktifkan kembali segmen OSM yang dinonaktifkan.
   - `--limit=N`: memproses hanya N elemen pertama dari berkas.

### Pemetaan tags dan klasifikasi

Klasifikasi ditentukan oleh `OsmFeatureClassifier` berdasarkan tag `highway`, `footway`, dan `foot`:

| Klasifikasi | Kondisi |
|---|---|
| `sidewalk` | `highway=footway` dan `footway=sidewalk` |
| `crossing` | `highway=footway` dan `footway=crossing` |
| `footway` | `highway=footway` tanpa subtype `sidewalk` atau `crossing` |
| `pedestrian` | `highway=pedestrian` |
| `steps` | `highway=steps` |
| `path` | `highway=path` dengan `foot=yes`, `foot=designated`, atau `foot=permissive` |

Pemetaan kolom saat impor:

- `source` = `osm`
- `source_type` = `way`
- `source_id` = ID elemen sebagai string
- `name` = nilai tag `name` yang di-trim, maksimal 255 karakter, atau `null` bila tidak ada
- `highway_type` = nilai tag `highway` huruf kecil
- `feature_classification` = hasil klasifikasi di atas
- `geometry_geojson` = GeoJSON `LineString` dengan koordinat `[longitude, latitude]`
- `bbox_min_lng`, `bbox_min_lat`, `bbox_max_lng`, `bbox_max_lat` = bounding box geometri
- `source_tags` = seluruh tag asli elemen
- `source_updated_at` = `timestamp` elemen OSM dalam UTC
- `last_synced_at` = waktu impor
- `is_active` = `true` untuk baris baru

Endpoint publik tidak mengembalikan seluruh `source_tags`. `OsmRelevantTags::filter` hanya meneruskan tag relevan berikut: `name`, `highway`, `footway`, `surface`, `smoothness`, `width`, `est_width`, `incline`, `kerb`, `wheelchair`, `tactile_paving`, `access`, `foot`, `sidewalk`, `sidewalk:left`, `sidewalk:right`, `sidewalk:both`, `crossing`, `lit`, `segregated`, `step_count`, `handrail`, `ramp`, `opening`, `check_date`, dan `survey:date`.

### Idempotensi, pembaruan, dan perlindungan data

- Impor mencari baris yang sudah ada berdasarkan `source=osm`, `source_type=way`, dan `source_id`, termasuk baris yang soft-deleted.
- Jika elemen yang sama muncul dua kali dalam satu berkas, elemen kedua dilewati dengan alasan duplikat.
- Jika baris sudah ada, impor memperbarui geometri, bounding box, klasifikasi, nama, `highway_type`, `source_tags`, `source_updated_at`, dan `last_synced_at` pada baris yang sama tanpa membuat duplikat.
- Jika `source_updated_at` di berkas lebih lama daripada data tersimpan, elemen dilewati kecuali `--force` dipakai.
- Jika baris OSM sudah soft-deleted, elemen dilewati kecuali `--force` dipakai untuk memulihkannya.
- Jika segmen OSM dinonaktifkan secara manual (`is_active=false`), impor biasa tidak mengubah `is_active`. `--force` mengaktifkannya kembali.
- Segmen manual (`source=manual`) tidak pernah dicocokkan atau ditimpa oleh impor OSM, termasuk segmen manual yang kebetulan memiliki `source_id` sama.
- Penilaian pada `segment_assessments` dan laporan pada `accessibility_reports` tidak disentuh oleh impor. Relasi dan foreign key tetap utuh.
- Impor tidak menghapus segmen yang tidak ada di berkas. Sinkronisasi penuh yang menghapus data tidak tersedia pada Tahap 4.

### Endpoint GeoJSON read-only

Route `GET /api/segments` (nama route `api.segments.index`) menyajikan `FeatureCollection` GeoJSON read-only untuk layer peta.

- Header respons: `Content-Type: application/geo+json; charset=UTF-8`.
- Hanya membaca segmen dengan `source=osm`, `is_active=true`, `feature_classification` terisi, dan geometri `LineString`.
- Parameter query:
  - `bbox=minLng,minLat,maxLng,maxLat`: opsional; keempat nilai harus numerik, bujur antara -180 dan 180, lintang antara -90 dan 90, serta nilai minimum lebih kecil dari nilai maksimum. Filter mencocokkan irisan bounding box segmen dengan bounding box permintaan.
  - `classification=sidewalk,steps`: opsional; daftar klasifikasi dipisahkan koma, tidak peka huruf besar kecil, dan harus termasuk nilai enum yang dikenal.
  - `limit`: opsional; bilangan bulat positif. Nilai default `OSM_ENDPOINT_DEFAULT_LIMIT` (500) dan nilai maksimum `OSM_ENDPOINT_MAX_LIMIT` (2000). Nilai di atas maksimum dipotong ke batas maksimum sehingga endpoint tidak pernah mengambil seluruh database tanpa batas.
- Properti setiap fitur: `source`, `source_type`, `source_id`, `source_url`, `name`, `highway_type`, `classification`, `classification_label`, `source_updated_at`, `last_synced_at`, `tags` (hasil filter whitelist), dan `data_status=osm_unverified`.
- `meta` respons memuat jumlah fitur, limit, batas maksimum, bbox, klasifikasi yang diminta, atribusi OpenStreetMap, lisensi ODbL 1.0, URL lisensi, URL copyright OpenStreetMap, dan disclaimer bahwa data OSM belum diverifikasi RuteRamah.
- Respons kosong tetap valid sebagai `FeatureCollection` dengan `features: []`.
- Parameter tidak valid menghasilkan status 422 dengan pesan JSON yang aman. Error database menghasilkan status 503 dengan pesan generik tanpa detail SQL; detail error dicatat di log aplikasi.
- Endpoint tidak melakukan join ke `segment_assessments`, `accessibility_reports`, atau tabel pengguna, sehingga tidak membocorkan laporan privat, catatan penilaian, atau PII. Tag di luar whitelist juga tidak dikirim.
- Query memakai kolom bounding box dan `where` biasa agar berjalan di SQLite dan PostgreSQL. Untuk peningkatan ke PostGIS, kolom geometri PostGIS dan index GIST dapat ditambahkan kemudian tanpa mengubah kontrak GeoJSON.

### Atribusi dan lisensi OpenStreetMap

- Data OpenStreetMap berlisensi Open Database License (ODbL) 1.0. Atribusi yang ditampilkan: `© kontributor OpenStreetMap`.
- Tautan atribusi dan ketentuan penggunaan: https://www.openstreetmap.org/copyright
- Tautan lisensi ODbL: https://opendatacommons.org/licenses/odbl/
- Ubin peta dasar memakai layanan standar OpenStreetMap yang tunduk pada Tile Usage Policy. Atribusi ubin dan atribusi data jalur ditampilkan terpisah pada strip atribusi peta.
- Data OSM adalah data komunitas. Status `osm_unverified` berarti data belum diperiksa atau diverifikasi oleh RuteRamah dan bukan penilaian keselamatan atau aksesibilitas.

## Validasi GeoJSON

Cast `App\Casts\GeoJson` menyimpan dan membaca geometri sebagai array PHP. Validasi yang dilakukan:

- Tipe harus salah satu dari `Point`, `MultiPoint`, `LineString`, `MultiLineString`, `Polygon`, `MultiPolygon`, atau `GeometryCollection`.
- Koordinat harus berupa angka berhingga.
- Bujur berada pada rentang -180 sampai 180 dan lintang pada -90 sampai 90.
- `LineString` minimal memiliki dua posisi, `Polygon` memiliki ring tertutup, dan `GeometryCollection` tidak kosong.
- Nilai disimpan sebagai JSON yang konsisten tanpa escape garis miring.

Validasi ini berjalan di level aplikasi. Constraint database memastikan kolom JSON valid secara sintaks, tetapi penulisan langsung lewat SQL dapat melewati validasi semantik GeoJSON. Impor OSM mengonversi way menjadi `LineString` dan memvalidasi minimal dua titik serta variasi koordinat sebelum menyimpan.

## Strategi migrasi SQLite ke PostgreSQL dan PostGIS

Kondisi saat ini:

- `.env` lokal memakai SQLite di `database/database.sqlite`.
- `.env.example` sudah mengarah ke PostgreSQL dengan nama database `ruteramah`.
- Server PostgreSQL, ekstensi PostGIS, dan ekstensi PHP `pdo_pgsql`/`pgsql` belum tersedia di lingkungan pengembangan ini.
- Seluruh migration Tahap 3 dan Tahap 4 tidak memakai tipe PostGIS, sehingga dirancang dapat berjalan di SQLite dan PostgreSQL biasa.

Langkah peralihan yang disarankan:

1. Cadangkan database SQLite dan berkas terkait sebelum memindahkan data.
2. Siapkan PostgreSQL, aktifkan ekstensi PHP `pdo_pgsql` dan `pgsql`, lalu buat database `ruteramah`.
3. Jalankan `CREATE EXTENSION IF NOT EXISTS postgis;` pada database tersebut bila PostGIS sudah disiapkan untuk tahap spasial berikutnya.
4. Salin konfigurasi `DB_*` dari `.env.example` ke `.env`, lalu jalankan `php artisan migrate` dan verifikasi seluruh migration serta constraint.
5. Pindahkan data yang ada dengan seeder atau skrip ekspor-impor terkontrol. Jangan menjalankan `migrate:fresh` pada database berisi data tanpa cadangan dan persetujuan.
6. Untuk integrasi PostGIS pada tahap berikutnya, tambahkan migration baru yang menambahkan kolom geometri PostGIS secara terpisah, isi dari `geometry_geojson` dengan fungsi konversi GeoJSON, verifikasi kesesuaian koordinat, lalu tambahkan index GIST. Kolom `geometry_geojson` dan kolom bounding box dapat dipertahankan sebagai format portabel dan cadangan.

## Keterbatasan teknis

- Belum ada tipe geometri PostGIS, index GIST, atau query spasial seperti pencarian segmen terdekat dan irisan garis lanjutan. Filter `bbox` endpoint memakai empat perbandingan kolom decimal, bukan fungsi spasial PostGIS. Index `latitude`/`longitude` pada laporan hanya membantu pencarian biasa.
- Pengujian otomatis Tahap 3 dan Tahap 4 dijalankan pada SQLite. Kesesuaian PostgreSQL dirancang melalui grammar Laravel, tetapi belum diuji pada server PostgreSQL nyata karena layanan dan ekstensi PHP belum tersedia.
- Validasi semantik GeoJSON, pasangan koordinat laporan, rentang koordinat, dan syarat `verified_at` dijalankan melalui model event. Penulisan SQL langsung dapat melewatinya, meskipun constraint enum, foreign key, dan unique index tetap ditegakkan database.
- Impor OSM sudah tersedia sebagai command lokal, tetapi belum ada data OSM produksi yang diimpor. Belum ada sinkronisasi periodik, sinkronisasi penuh yang menghapus data, atau pengambilan langsung dari Overpass API.
- Endpoint `GET /api/segments` bersifat read-only. Satu-satunya endpoint tulis publik adalah `POST /laporan` untuk pengiriman laporan anonim. Belum ada API CRUD umum, autentikasi peran moderator, dashboard admin, atau endpoint publik untuk mengubah status laporan.
- Belum ada penilaian aksesibilitas otomatis, rekomendasi rute, pencarian lokasi, atau lapisan penilaian terverifikasi di peta. Warna dan pola garis hanya membedakan klasifikasi OSM.
- Soft delete mempertahankan keunikan identitas OSM. Impor memperbarui baris yang sudah ada (`source`, `source_type`, `source_id`) dan memulihkan baris soft-deleted hanya dengan `--force`.
- Laporan masyarakat yang dikirim melalui `/peta` belum memiliki tampilan tindak lanjut publik, dashboard moderator, atau proses verifikasi. Nomor referensi hanya dikembalikan saat pengiriman berhasil.
- Lingkungan lokal belum mengaktifkan GD/Imagick sehingga pengujian pemrosesan foto berjalan melalui fallback pure-PHP; jalur GD/Imagick belum diuji pada lingkungan ini.

## Pengujian Tahap 3 sampai Tahap 5

Berkas pengujian:

- `tests/Feature/DatabaseSchemaTest.php`: keberadaan tabel dan kolom, kolom privasi yang tidak boleh ada, unique constraint OSM, foreign key, penolakan hard delete, validasi nilai enum, dan perilaku `nullOnDelete` pada moderator.
- `tests/Feature/AccessibilityModelsTest.php`: relasi Eloquent, cast enum/boolean/decimal/timestamp/JSON, relasi moderator, aturan OSM dan laporan `pending`, kewajiban `verified_at`, scope status dan kedaluwarsa, histori penilaian, validasi koordinat, serta validasi GeoJSON.
- `tests/Feature/AccessibilityReportSubmissionTest.php`: pengiriman valid dengan koordinat dan segmen OSM, kategori invalid, deskripsi kosong atau di luar batas, koordinat invalid atau tidak lengkap, tanggal observasi di masa depan, persetujuan wajib, honeypot, unggah foto valid dengan metadata yang dibersihkan, MIME palsu, ukuran berlebih, jumlah foto berlebih, rollback transaksi yang membersihkan berkas, kegagalan pemrosesan foto, rate limiting, keunikan `public_reference`, tidak adanya data pribadi yang tersimpan, XSS tersimpan sebagai teks biasa, batas ukuran request, fallback non-JavaScript, dan middleware route.
- `tests/Unit/ReportPhotoProcessorTest.php`: penghapusan metadata JPEG/PNG/WebP, verifikasi gambar tetap valid, penolakan konten non-gambar atau rusak, dan penolakan dimensi berlebih.
- `tests/Unit/OsmFeatureClassifierTest.php`: pemetaan klasifikasi yang didukung, penolakan kombinasi di luar cakupan, tidak mengubah metadata `sidewalk` menjadi geometri, style tanpa label keselamatan, dan filter tag relevan.
- `tests/Feature/OsmImportTest.php`: impor fixture valid, penolakan berkas tidak valid (ukuran, tipe, JSON, path traversal, ekstensi, direktori), elemen invalid dengan alasan, duplikat dalam berkas, idempotensi, pembaruan geometri dan tag, timestamp lebih lama, `--dry-run`, `--limit`, perlindungan segmen manual, preservasi assessment dan laporan, soft delete, serta `--force`.
- `tests/Feature/SegmentGeoJsonEndpointTest.php`: FeatureCollection kosong, properti publik aman tanpa PII, filter klasifikasi dan bbox, validasi parameter, limit default dan maksimum, penolakan geometri non-LineString, error database aman, dan route read-only.
- `tests/Feature/PublicPagesTest.php` dan `tests/Feature/MapPageTest.php`: halaman publik, konfigurasi peta, kontrol, layer OSM, legenda, panel detail, atribusi, status data, markup formulir laporan, dan konfigurasi laporan.
- `tests/Fixtures/osm/depok-pilot-sample.json`: fixture enam klasifikasi OSM untuk pengujian, bukan data produksi.
- `tests/Fixtures/reports/`: fixture gambar kecil JPEG, PNG, dan WebP, termasuk versi dengan metadata EXIF/GPS, komentar, teks PNG, EXIF/XMP WebP, dan ICCP untuk pengujian pembersihan metadata. Fixture ini bukan foto lapangan nyata.

Perintah verifikasi:

```bash
php artisan migrate
php artisan test
vendor/bin/pint --test
composer validate --strict --no-check-publish
npm run build
php artisan route:list --except-vendor
```
