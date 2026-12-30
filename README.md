# RuteRamah

**Jalur Lebih Mudah, Mobilitas Lebih Ramah.**

Platform pemetaan aksesibilitas yang membantu masyarakat menemukan dan berbagi informasi mengenai kondisi jalur pedestrian untuk penyandang disabilitas, pengguna kursi roda, lansia, pengguna stroller, serta masyarakat umum.

RuteRamah dikembangkan untuk mendukung terciptanya lingkungan pedestrian yang lebih inklusif melalui pemetaan, kontribusi masyarakat, dan informasi aksesibilitas yang dapat diverifikasi.

---

## Daftar Isi

- [Tentang RuteRamah](#tentang-ruteramah)
- [Latar Belakang](#latar-belakang)
- [Tujuan Proyek](#tujuan-proyek)
- [Fitur Utama](#fitur-utama)
- [Prinsip dan Integritas Data](#prinsip-dan-integritas-data)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi dan Menjalankan Aplikasi](#instalasi-dan-menjalankan-aplikasi)
- [Integrasi OpenStreetMap](#integrasi-openstreetmap)
- [Struktur Database](#struktur-database)
- [Struktur Direktori](#struktur-direktori)
- [Keamanan dan Privasi](#keamanan-dan-privasi)
- [Aksesibilitas Antarmuka](#aksesibilitas-antarmuka)
- [Batasan Pengembangan](#batasan-pengembangan)
- [Dokumentasi](#dokumentasi)
- [Lisensi dan Atribusi](#lisensi-dan-atribusi)
- [Pengembang](#pengembang)

---

## Tentang RuteRamah

RuteRamah merupakan aplikasi berbasis web yang berfokus pada pemetaan aksesibilitas jalur pedestrian.

Aplikasi ini dirancang agar masyarakat tidak hanya dapat melihat peta dan lokasi, tetapi juga memperoleh informasi mengenai karakteristik jalur pedestrian, seperti keberadaan trotoar, kondisi permukaan, kemiringan, ramp, paving taktil, penyeberangan, dan hambatan yang dapat memengaruhi mobilitas.

RuteRamah juga menyediakan mekanisme pelaporan anonim agar masyarakat dapat berkontribusi menyampaikan kondisi jalur yang mereka temukan.

Informasi yang berasal dari OpenStreetMap, laporan masyarakat, dan hasil penilaian aksesibilitas dikelola secara terpisah untuk menjaga keakuratan informasi.

**Wilayah pengembangan awal:** Kota Depok, Jawa Barat, Indonesia.

## Latar Belakang

Aksesibilitas jalur pedestrian merupakan salah satu aspek penting dalam menciptakan lingkungan yang inklusif.

Namun, tidak semua jalur pejalan kaki memiliki kondisi yang sesuai untuk setiap pengguna. Trotoar yang terhalang, permukaan jalan yang rusak, ketiadaan ramp, kemiringan yang terlalu tinggi, dan fasilitas penyeberangan yang kurang memadai dapat menjadi hambatan bagi masyarakat dengan kebutuhan mobilitas yang berbeda.

Informasi mengenai kondisi tersebut juga belum tentu tersedia secara terstruktur dan mudah ditemukan dalam satu platform.

RuteRamah dikembangkan sebagai upaya untuk mengatasi permasalahan tersebut melalui pemanfaatan teknologi pemetaan digital, data geospasial, dan partisipasi masyarakat.

## Tujuan Proyek

1. Menyediakan informasi pemetaan jalur pedestrian yang lebih terstruktur.
2. Membantu masyarakat mengenali karakteristik dan kondisi jalur pedestrian.
3. Memfasilitasi pelaporan kondisi fasilitas pedestrian oleh masyarakat.
4. Menyediakan mekanisme verifikasi informasi sebelum digunakan sebagai data aksesibilitas.
5. Mendukung pengembangan sistem navigasi yang mempertimbangkan kebutuhan mobilitas pengguna.
6. Mendorong pemanfaatan data terbuka untuk pengembangan lingkungan yang lebih inklusif.

## Fitur Utama

### 1. Peta Interaktif

- Peta interaktif menggunakan Leaflet dan OpenStreetMap.
- Tampilan awal berpusat pada wilayah Kota Depok.
- Kontrol zoom dan navigasi peta.
- Tombol untuk mengembalikan tampilan ke area awal.
- Fitur lokasi pengguna berdasarkan izin browser.
- Tampilan responsif untuk desktop, tablet, dan smartphone.

### 2. Pemetaan Jalur Pedestrian

- Mengambil data jalur pedestrian dari OpenStreetMap.
- Mengimpor data OSM melalui file ekspor JSON.
- Mengubah geometri jalur menjadi GeoJSON LineString.
- Mengklasifikasikan objek pedestrian berdasarkan tag OpenStreetMap.
- Menampilkan geometri jalur pada peta menggunakan layer Leaflet.
- Menampilkan informasi sumber dan identitas objek OSM.

Klasifikasi objek yang didukung:

| Klasifikasi | Keterangan |
|---|---|
| `sidewalk` | Jalur trotoar yang dipetakan sebagai objek tersendiri |
| `crossing` | Jalur penyeberangan pejalan kaki |
| `footway` | Jalur khusus pejalan kaki |
| `pedestrian` | Area atau jalur pedestrian |
| `steps` | Jalur berupa tangga |
| `path` | Jalur yang mengizinkan akses pejalan kaki berdasarkan tag OSM |

Warna dan pola garis digunakan untuk membedakan jenis objek, bukan untuk menunjukkan bahwa suatu jalur aman atau ramah kursi roda.

### 3. Informasi Jalur dari OpenStreetMap

- Menampilkan nama jalur apabila tersedia.
- Menampilkan klasifikasi jalur.
- Menampilkan tag OSM yang relevan.
- Menampilkan ID objek dan tautan sumber OpenStreetMap.
- Membedakan informasi yang tersedia dan belum diketahui.
- Menampilkan keterangan bahwa data OSM belum diverifikasi oleh RuteRamah.

### 4. Pelaporan Kondisi Jalur oleh Masyarakat

Masyarakat dapat mengirimkan laporan tanpa perlu membuat akun.

Fitur pelaporan meliputi:

- Memilih lokasi melalui peta.
- Memindahkan marker lokasi laporan.
- Memilih segmen pedestrian yang tersedia.
- Menggunakan lokasi GPS berdasarkan izin pengguna.
- Memilih kategori permasalahan.
- Menambahkan deskripsi kondisi.
- Mengunggah maksimal tiga foto pendukung.
- Melihat pratinjau dan menghapus foto sebelum dikirim.
- Mendapatkan nomor referensi laporan setelah pengiriman berhasil.

Kategori laporan yang tersedia:

| Kategori | Keterangan |
|---|---|
| `blocked_sidewalk` | Trotoar terhalang |
| `damaged_surface` | Permukaan jalur rusak |
| `missing_ramp` | Ramp tidak tersedia |
| `dangerous_crossing` | Penyeberangan berbahaya |
| `missing_tactile_paving` | Paving taktil tidak tersedia |
| `other` | Permasalahan lainnya |

Seluruh laporan masyarakat secara otomatis disimpan dengan status `pending` dan belum dianggap sebagai informasi aksesibilitas terverifikasi.

### 5. Pengelolaan Foto Laporan

- Maksimal tiga foto per laporan.
- Maksimal 5 MB untuk setiap foto.
- Mendukung JPEG, PNG, dan WebP.
- Pemeriksaan tipe dan isi file.
- Penghapusan metadata gambar sebelum penyimpanan.
- Nama file menggunakan UUID.
- Penyimpanan menggunakan private filesystem.
- Tidak menyediakan URL publik langsung untuk lampiran laporan.

---

## Prinsip dan Integritas Data

RuteRamah menerapkan pemisahan antara sumber data, laporan masyarakat, dan hasil penilaian aksesibilitas.

Terdapat tiga jenis informasi utama:

**Data jalur pedestrian**

Informasi geometri dan atribut jalur yang berasal dari OpenStreetMap atau sumber manual.

**Laporan masyarakat**

Informasi mengenai kondisi atau permasalahan jalur yang disampaikan pengguna dan masih memerlukan pemeriksaan.

**Penilaian aksesibilitas**

Hasil penilaian kondisi jalur berdasarkan observasi dan proses verifikasi.

Aturan utama yang diterapkan:

- Data OpenStreetMap tidak otomatis dianggap sebagai data aksesibilitas terverifikasi.
- Laporan masyarakat tidak otomatis menghasilkan penilaian aksesibilitas.
- Informasi yang belum tersedia tidak boleh disimpulkan sebagai fasilitas yang tidak ada.
- Penilaian memiliki waktu observasi dan masa berlaku.
- Penilaian yang melewati masa berlaku dapat dikenali sebagai data kedaluwarsa.
- Histori penilaian dipertahankan agar perubahan kondisi dapat ditelusuri.

Prinsip ini diterapkan untuk menghindari penyampaian informasi yang dapat menyesatkan pengguna.

## Teknologi

RuteRamah dikembangkan menggunakan teknologi berikut:

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12 |
| Bahasa pemrograman backend | PHP 8.2+ |
| Frontend | Blade |
| Styling | Tailwind CSS 4 |
| JavaScript | JavaScript ES Modules |
| Peta interaktif | Leaflet 1.9.4 |
| Data peta | OpenStreetMap |
| Format geometri | GeoJSON |
| Database lokal | SQLite |
| Database target | PostgreSQL + PostGIS |
| Asset bundler | Vite 6 |
| Pengujian | PHPUnit 11 |
| Font Display | Bricolage Grotesque |
| Font UI | Atkinson Hyperlegible |

**Catatan database:** SQLite telah digunakan dan diuji untuk pengembangan lokal. PostgreSQL + PostGIS merupakan target pengembangan berikutnya dan belum diverifikasi melalui pengujian pada server PostgreSQL nyata.

## Persyaratan Sistem

Untuk menjalankan aplikasi secara lokal dibutuhkan:

- PHP 8.2 atau lebih baru.
- Composer 2.
- Node.js 20 atau lebih baru.
- NPM.
- Git.
- Database SQLite untuk pengembangan lokal.

Ekstensi PHP yang umum dibutuhkan Laravel antara lain:

- Ctype
- cURL
- DOM
- Fileinfo
- Filter
- Hash
- Mbstring
- OpenSSL
- PCRE
- PDO
- Session
- Tokenizer
- XML

## Instalasi dan Menjalankan Aplikasi

### 1. Clone Repository

```bash
git clone https://github.com/ahmadragiel/rute-ramah.git
```

Masuk ke direktori proyek:

```bash
cd rute-ramah
```

### 2. Install Dependency

Install dependency PHP:

```bash
composer install
```

Install dependency frontend:

```bash
npm install
```

### 3. Konfigurasi Environment

Buat file `.env` dari template:

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

Untuk menjalankan aplikasi menggunakan SQLite, sesuaikan konfigurasi database pada `.env`:

```dotenv
APP_NAME=RuteRamah
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=sqlite
```

Hapus atau kosongkan konfigurasi database PostgreSQL berikut pada `.env` lokal:

```dotenv
DB_HOST=
DB_PORT=
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
```

Konfigurasi `.env.example` tetap menggunakan PostgreSQL sebagai database target.

### 4. Siapkan Database SQLite

Windows PowerShell:

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force
```

Linux/macOS:

```bash
touch database/database.sqlite
```

Generate application key:

```bash
php artisan key:generate
```

Jalankan migration:

```bash
php artisan migrate
```

Jangan menjalankan `migrate:fresh` pada database yang berisi data tanpa melakukan backup terlebih dahulu.

### 5. Build Frontend

```bash
npm run build
```

### 6. Jalankan Aplikasi

```bash
php artisan serve
```

Buka aplikasi melalui:

```text
http://127.0.0.1:8000
```

Halaman peta:

```text
http://127.0.0.1:8000/peta
```

---

## Integrasi OpenStreetMap

RuteRamah menggunakan OpenStreetMap sebagai sumber data pemetaan dan penyedia ubin peta dasar.

### Proses Impor Data

Data pedestrian dapat diimpor melalui file ekspor JSON dari Overpass Turbo.

Area ekspor ditentukan melalui bounding box agar pengambilan data dapat dibatasi pada kawasan pilot yang dipilih.

Contoh query Overpass QL:

```overpassql
[out:json][timeout:60];
(
  way["highway"~"^(footway|pedestrian|steps)$"]({{bbox}});
  way["highway"="path"]["foot"~"^(yes|designated|permissive)$"]({{bbox}});
);
out meta geom;
```

Simpan file hasil ekspor pada:

```text
storage/app/imports/osm/depok-pilot.json
```

Lakukan simulasi impor terlebih dahulu:

```bash
php artisan osm:import storage/app/imports/osm/depok-pilot.json --dry-run
```

Jika hasil pemeriksaan sudah sesuai, jalankan impor:

```bash
php artisan osm:import storage/app/imports/osm/depok-pilot.json
```

Opsi impor:

| Opsi | Fungsi |
|---|---|
| `--dry-run` | Menjalankan simulasi tanpa mengubah database |
| `--force` | Memperbarui atau memulihkan data OSM yang memenuhi aturan force |
| `--limit=N` | Membatasi jumlah elemen yang diproses |

Proses impor dirancang idempoten sehingga objek dengan identitas sumber yang sama tidak menghasilkan duplikasi.

### Endpoint GeoJSON

RuteRamah menyediakan endpoint read-only:

```http
GET /api/segments
```

Endpoint menghasilkan data berformat GeoJSON FeatureCollection.

Parameter yang tersedia:

| Parameter | Fungsi |
|---|---|
| `bbox` | Memfilter berdasarkan bounding box |
| `classification` | Memfilter klasifikasi jalur |
| `limit` | Membatasi jumlah fitur yang dikembalikan |

Contoh:

```text
/api/segments?classification=sidewalk,footway&limit=100
```

Batas jumlah fitur:
- Default: 500.
- Maksimum: 2.000.

Endpoint ini hanya menampilkan segmen OSM aktif yang memiliki geometri dan klasifikasi yang sesuai.

### Atribusi OpenStreetMap

Data OpenStreetMap digunakan berdasarkan Open Database License (ODbL).

Atribusi sumber data tersedia pada halaman peta dan mengarah ke:

https://www.openstreetmap.org/copyright

Penggunaan ubin standar OpenStreetMap tetap harus mengikuti kebijakan penggunaan layanan:

https://operations.osmfoundation.org/policies/tiles/

Untuk penggunaan production dengan trafik tinggi, diperlukan penyedia ubin yang sesuai dengan kebutuhan aplikasi atau infrastruktur tile sendiri.

---

## Struktur Database

RuteRamah memiliki empat tabel utama untuk pengelolaan data aksesibilitas.

| Tabel | Fungsi |
|---|---|
| `pedestrian_segments` | Menyimpan geometri dan informasi segmen pedestrian |
| `segment_assessments` | Menyimpan riwayat penilaian aksesibilitas |
| `accessibility_reports` | Menyimpan laporan kondisi jalur dari masyarakat |
| `report_attachments` | Menyimpan metadata foto pendukung laporan |

Relasi utama:

```text
users
  |
  |-- segment_assessments
  |
  |-- accessibility_reports
           |
           |-- report_attachments

pedestrian_segments
  |
  |-- segment_assessments
  |
  |-- accessibility_reports
```

Data penilaian dan laporan menggunakan relasi terpisah agar sumber informasi serta proses verifikasi dapat ditelusuri secara konsisten.

Rincian ERD, atribut, constraint, dan hubungan antarentitas tersedia pada:

`docs/ARSITEKTUR-DATA.md`

---

## Struktur Direktori

Struktur utama aplikasi:

```text
rute-ramah/
│
├── app/
│   ├── Casts/
│   ├── Console/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   └── Services/
│       ├── Osm/
│       └── Reports/
│
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
│
├── docs/
│   ├── ARSITEKTUR-DATA.md
│   └── PENGEMBANGAN.md
│
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── components/
│       ├── layouts/
│       └── pages/
│
├── routes/
│   ├── api.php
│   └── web.php
│
├── storage/
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── Fixtures/
│
├── artisan
├── composer.json
├── package.json
├── DESIGN.md
├── LICENSE
└── README.md
```

File environment, database lokal, dependency, konfigurasi AI lokal, foto laporan, dan file ekspor OSM mentah tidak disertakan dalam repository.

---

## Keamanan dan Privasi

RuteRamah menerapkan beberapa mekanisme keamanan dasar:

- CSRF protection pada pengiriman formulir.
- Server-side validation.
- Rate limiting pengiriman laporan.
- Honeypot untuk mengurangi spam otomatis.
- Pembatasan ukuran request dan file.
- Validasi MIME serta konten gambar.
- Random filename menggunakan UUID.
- Penyimpanan foto laporan secara privat.
- Pembersihan metadata gambar.
- Pencegahan XSS melalui pemrosesan input yang sesuai.
- Penggunaan transaksi database untuk menjaga integritas data.

Pengiriman laporan tidak mewajibkan pembuatan akun.

Informasi pribadi seperti nama, email, nomor telepon, dan user agent tidak disimpan pada tabel laporan. IP hanya digunakan dalam bentuk hash HMAC untuk keperluan pembatasan pengiriman.

Koordinat yang dipilih pengguna dapat disimpan sebagai bagian dari laporan, sesuai tindakan pengiriman yang dilakukan pengguna.

---

## Aksesibilitas Antarmuka

Aksesibilitas bukan hanya fitur yang dipetakan, tetapi juga prinsip dalam pengembangan antarmuka RuteRamah.

Beberapa penerapannya meliputi:

- Penggunaan semantic HTML.
- Skip navigation link.
- Keyboard navigation.
- Fokus keyboard yang terlihat.
- Label formulir yang jelas.
- Target sentuh minimal 44 piksel untuk kontrol utama.
- Kontras warna yang diperhatikan.
- Dukungan `prefers-reduced-motion`.
- Dialog yang mengelola perpindahan dan pengembalian fokus.
- Live region untuk informasi status.
- Informasi tekstual pendamping peta.
- Tipografi Atkinson Hyperlegible untuk mendukung keterbacaan.

Antarmuka juga diuji menggunakan axe-core dan pengujian browser otomatis.

---

## Batasan Pengembangan

RuteRamah masih dalam tahap pengembangan aktif.

Beberapa batasan yang perlu diketahui:

1. Ekspor data OSM nyata untuk kawasan pilot Depok belum diimpor ke database. Mekanisme impor dan tampilan layer telah diuji menggunakan fixture pengujian.
2. PostgreSQL dan PostGIS belum tersedia pada lingkungan pengembangan yang digunakan. Pengujian database saat ini dilakukan menggunakan SQLite.
3. Penyimpanan geometri masih menggunakan GeoJSON, belum menggunakan tipe geometri PostGIS dan spatial index GIST.
4. Sistem autentikasi moderator dan dashboard verifikasi belum tersedia.
5. Laporan masyarakat yang dikirim masih berada dalam status pending karena proses moderasi belum diimplementasikan.
6. Halaman pelacakan status laporan berdasarkan nomor referensi belum tersedia.
7. Penilaian aksesibilitas terverifikasi belum tersedia sebagai fitur pengelolaan moderator.
8. Pencarian lokasi dan algoritma navigasi pedestrian belum diimplementasikan.
9. Sinkronisasi data OpenStreetMap secara periodik belum tersedia.

RuteRamah tidak menjamin bahwa suatu jalur aman atau dapat dilalui oleh semua pengguna. Informasi aksesibilitas hanya dapat disajikan setelah tersedia data yang memadai dan proses verifikasi yang sesuai.

---

## Dokumentasi

Dokumentasi pengembangan tersedia dalam direktori `docs/`.

| Dokumen | Keterangan |
|---|---|
| `DESIGN.md` | Arah visual, palet warna, tipografi, dan keputusan desain UI/UX |
| `docs/ARSITEKTUR-DATA.md` | ERD, struktur tabel, relasi, integritas data, dan aturan pengelolaan |
| `docs/PENGEMBANGAN.md` | Panduan instalasi, konfigurasi, impor OSM, perintah, dan proses pengembangan |

---

## Lisensi dan Atribusi

Source code proyek RuteRamah menggunakan **MIT License**. Lihat file `LICENSE` untuk ketentuan lengkap.

Data OpenStreetMap merupakan sumber eksternal yang memiliki ketentuan lisensi tersendiri, yaitu Open Database License (ODbL).

Penggunaan data dan ubin OpenStreetMap tetap mengikuti ketentuan atribusi serta kebijakan penggunaan dari penyedia masing-masing.

---

## Pengembang

**Ahmad Ragiel Zaini**

Mahasiswa Teknik Informatika yang mengembangkan RuteRamah sebagai proyek teknologi untuk mendukung aksesibilitas dan mobilitas pedestrian yang lebih inklusif.

GitHub: https://github.com/ahmadragiel

Repository: https://github.com/ahmadragiel/rute-ramah

---

**RuteRamah — Jalur Lebih Mudah, Mobilitas Lebih Ramah.**