# RuteRamah Design Direction

## Design Read

Reading this as: a public pedestrian accessibility mapping homepage for disabled people, wheelchair users, older adults, stroller users, and general pedestrians, in a warm civic wayfinding visual language, dial ENERGY 2 / RHYTHM 2 / MOTION 1.

## Arah visual

- Ide utama: ramah dan jelas seperti rambu lingkungan, bukan tampilan klinis atau dashboard.
- Motif identitas: satu garis rute dengan titik waypoint. Motif ini dipakai pada brand mark, ilustrasi atribut, pemisah visual, dan legenda garis peta agar terasa seperti jalur pejalan kaki.
- Tema terang tetap: dipilih karena penggunaan di luar ruang dan siang hari menuntut keterbacaan tinggi. Permukaan kertas hangat mengurangi silau, sementara teks hijau tua menjaga kontras.
- Gerak: hanya umpan balik hover dan fokus sesuai MOTION 1. Tidak ada animasi berulang atau dekoratif.
- Fokus utama setiap layar: satu pesan besar dan satu panel pendukung. Keputusan visual lain mengalah pada keduanya.

## Palet

| Token | Nilai | Alasan |
|---|---|---|
| `paper` | `#F6F1E5` | Latar utama kertas hangat, tidak menyilaukan, dan memberi karakter lingkungan. |
| `cream` | `#FFFCF5` | Permukaan terang dan tombol di atas warna clay. |
| `ink` | `#17231F` | Teks utama dengan kontras 14.37:1 di atas paper. |
| `forest` | `#123C35` | Warna utama RuteRamah untuk tombol, panel gelap, dan teks penting. Kontras 10.81:1 di atas paper. |
| `forest-deep` | `#0B2A25` | Footer dan state hover, lebih dalam dari warna utama. |
| `clay` | `#A63A20` | Satu warna aksen untuk sorotan, fokus, dan penanda rute. Kontras 5.74:1 di atas paper dan 6.31:1 dengan cream. |
| `clay-light` | `#F3B99F` | Aksen teks di atas permukaan forest dengan kontras 7.11:1. |
| `moss` | `#DDE8DE` | Permukaan lembut untuk pemisah section dan state hover. |
| `muted` | `#4F625C` | Teks sekunder dengan kontras 5.76:1 di atas paper. |
| `line` | `#D8D0BF` | Garis pemisah dan border dekoratif, tidak dipakai untuk teks. |
| `focus-light` | `#FFD8BF` | Outline fokus di atas permukaan gelap atau clay, kontras 9.18:1 di atas forest. |

Palet inti terdiri dari forest dan clay, ditambah netral paper, cream, ink, muted, dan moss. Tidak ada gradient, glow, glassmorphism, atau bayangan dekoratif.

## Tipografi

- **Display:** Bricolage Grotesque variable, di-host lokal melalui `@fontsource-variable/bricolage-grotesque`. Dipilih karena bentuk humanis dan sedikit editorial memberi karakter ramah dan sipil, bukan font default AI.
- **Body dan UI:** Atkinson Hyperlegible, di-host lokal melalui `@fontsource/atkinson-hyperlegible`. Dipilih karena dirancang Braille Institute untuk keterbacaan pengguna low vision, sejalan dengan misi aksesibilitas RuteRamah.
- Fallback: system sans-serif jika font lokal gagal dimuat.
- Hierarki: H1 36-60px, H2 30-40px, body 16-18px dengan line-height 1.6-1.8. Teks panjang dibatasi sekitar 65 karakter per baris.

## Spacing, radius, dan elevasi

- Container maksimal 1152px dengan gutter 20px di ponsel dan 32px di layar lebih lebar.
- Section memakai jarak vertikal 64-96px di desktop dan 48-64px di ponsel.
- Radius konsisten: 6px untuk badge angka, 8px untuk kontrol, 16px untuk panel, dan 24px untuk panel hero utama. Tidak ada elemen yang dibuat pill tanpa alasan.
- Elevasi datar: hierarki dibangun dengan warna, border, dan whitespace, bukan shadow. Ini menjaga tampilan tenang dan tajam di layar luar ruang.
- Aksen clay hanya muncul di kicker, ikon atribut, penanda waypoint, badge angka, garis fokus, bullet penting, tautan kembali, dan CTA penutup. Di atas permukaan gelap, aksen diganti `clay-light` agar kontras tetap di atas 7:1.

## Dial dan lever

- **ENERGY 2:** headline tegas dan panel gelap, tetapi ritme tetap tenang dan tidak berteriak.
- **RHYTHM 2:** bergantian antara hero dua kolom asimetris, band warna lembut, daftar definisi, area fitur asimetris, band gelap, dan CTA clay. Tidak ada grid kartu identik berulang.
- **MOTION 1:** transisi warna dan underline pada hover serta fokus. Reduced motion dimatikan dengan aman.
- Whitespace dipakai sebagai struktur pemisah, bukan sisa ruang.
- Satu aksen utama per layar; tidak ada aksen yang disebar ke semua elemen.

## Alasan keputusan utama (R-31)

- **Warna:** forest memberi kesan dapat dipercaya dan tenang, clay memberi kehangatan manusiawi dan sekaligus berfungsi sebagai warna fokus yang kontras.
- **Layout:** grid 12 kolom asimetris dengan garis editorial dan daftar definisi, bukan kartu dashboard, karena pengguna perlu memindai informasi tanpa merasa sedang membuka panel admin.
- **Tipografi:** Atkinson Hyperlegible mendukung keterbacaan low vision, Bricolage Grotesque memberi identitas visual yang ramah.
- **Spacing:** skala longgar di section dan rapat di dalam kelompok informasi agar hubungan antar-atribut jelas.
- **Tanpa kartu bertumpuk:** fitur ditulis sebagai artikel dan daftar dengan border atas, bukan kotak di dalam kotak.
- **Ikon:** ikon garis sederhana dibuat khusus untuk atribut yang benar-benar dipetakan, yaitu permukaan, mobilitas, penyeberangan, hambatan, ramp, dan rute. Tidak ada ikon dekoratif pengganti makna.
- **Ilustrasi:** garis rute abstrak dipakai sebagai motif identitas, bukan peta palsu atau data lokasi fiktif.
- **Tanpa shadow dan gradient:** kontras dan bidang warna sudah cukup memisahkan hierarki, sehingga dekorasi tidak diperlukan.

## Halaman peta interaktif

- **Komposisi:** peta dasar menempati 8 kolom dan panel status data menempati 4 kolom pada desktop. Di layar kecil peta tampil lebih dulu, lalu panel status dan penjelasan tekstual.
- **Kontrol:** tombol `Perkecil`, `Perbesar`, `Awal Depok`, dan `Lokasi saya` berada di toolbar di atas kanvas, bukan melayang di atas peta. Alasan: target sentuh 44px lebih mudah dijangkau, tidak menutupi peta, dan urutan Tab mengikuti urutan visual.
- **Warna peta:** latar kanvas memakai `moss`, toolbar `paper`, kartu `cream`, dan fokus tetap `clay`. Tombol kontrol memakai border `forest` penuh agar batas kontrol tetap terbaca di atas permukaan terang.
- **Atribusi:** atribusi ubin OpenStreetMap dan atribusi data jalur OSM dengan lisensi ODbL ditempatkan pada strip tetap di bawah kanvas agar selalu terlihat dan tidak tertutup overlay pemuatan atau kesalahan. Tautan menuju https://www.openstreetmap.org/copyright.
- **Penanda pengguna:** satu-satunya penanda titik di peta adalah titik `Lokasi Anda` berwarna `clay` dengan cincin `cream` dan area akurasi `forest` transparan. Penanda ini hanya muncul setelah pengguna meminta lokasi. Tidak ada penanda lokasi contoh atau garis rute.
- **Status:** overlay memuat dan kesalahan memakai permukaan `paper` solid dengan teks biasa, bukan peta yang diredupkan. Pilihan ini menjaga keterbacaan dan memberi satu tindakan jelas saat peta gagal dimuat.
- **Penjelasan tekstual:** bagian di bawah peta menyediakan ringkasan isi, kontrol, dan batasan data untuk pengguna pembaca layar atau pengguna yang tidak dapat memakai peta visual.

## Layer jalur OpenStreetMap

- **Fungsi warna dan pola:** warna diambil dari palet yang sudah ada, yaitu `forest`, `clay`, dan `muted`. Pola garis solid, putus-putus, dan titik dipakai untuk membedakan klasifikasi objek tanpa menambah warna baru dan tanpa menyiratkan tingkat keselamatan.
- **Alasan pemisahan:** pengguna perlu membedakan jenis objek OSM, bukan menerima label aman atau ramah kursi roda dari data komunitas yang belum diverifikasi. Karena itu tidak ada warna hijau atau merah semantik, tidak ada ikon centang, dan tidak ada label "aman" pada layer.

| Klasifikasi | Warna | Pola | Alasan pembeda |
|---|---|---|---|
| `sidewalk` | `forest` `#123C35` | solid, tebal 5 | Trotoar sebagai objek utama yang perlu dikenali cepat. |
| `crossing` | `clay` `#A63A20` | solid, tebal 5 | Penyeberangan adalah titik perhatian, memakai satu aksen clay. |
| `footway` | `muted` `#4F625C` | solid, tebal 4 | Jalur pejalan kaki umum tampil lebih tenang dari trotoar dan penyeberangan. |
| `pedestrian` | `forest` `#123C35` | putus-putus `10 6` | Area pedestrian dibedakan dari trotoar lewat pola, bukan klaim kualitas. |
| `steps` | `clay` `#A63A20` | titik `3 5` | Tangga mudah dikenali sebagai objek berbeda, tanpa label aksesibilitas. |
| `path` | `muted` `#4F625C` | titik `2 7` | Path untuk pejalan kaki dibedakan dari footway lewat pola jarang. |

- **Legenda:** legenda berada di panel status gelap, memakai contoh garis SVG dengan warna dan pola yang sama seperti layer. Setiap legenda disertai catatan bahwa warna dan pola hanya membedakan jenis objek OSM, bukan penilaian keamanan atau aksesibilitas.
- **Panel detail:** panel `cream` di kolom samping muncul setelah garis dipilih. Informasi yang tersedia ditampilkan sebagai daftar definisi, sedangkan informasi yang tidak tercatat ditampilkan pada bagian "Belum diketahui dari data OSM". Tag kosong tidak ditampilkan sebagai fasilitas tidak ada. Tautan sumber menuju way OpenStreetMap dan panel menutup dengan tombol Tutup atau Escape.
- **Status layer terpisah:** panel status layer berada di bawah kanvas dan memiliki state memuat, siap dengan jumlah segmen, kosong, dan gagal dengan tombol `Coba muat layer`. State ini tidak menutupi peta dasar sehingga pengguna tetap dapat menjelajah jalan saat layer gagal dimuat.
- **Interaksi keyboard:** setiap garis dapat difokuskan dengan Tab dan dipilih dengan Enter atau Spasi. Fokus memakai outline `clay`, dan fokus dikembalikan ke garis setelah panel detail ditutup bila sebelumnya berada di panel.
- **Kejujuran data:** halaman dan panel detail menyatakan bahwa data OSM adalah data komunitas yang belum diverifikasi RuteRamah dan bukan penilaian aksesibilitas. Tidak ada angka fiktif atau klaim kualitas jalur.

## Formulir laporan kondisi jalur

- **Tombol utama:** `Laporkan Kondisi Jalur` memakai latar `clay` dengan teks `cream` di atas halaman, menjadi satu aksi utama di luar toolbar peta. Tombol ini membuka dialog modal, bukan halaman terpisah, agar pengguna tetap melihat konteks peta.
- **Dialog:** permukaan `cream` dengan header `paper`, radius 16 px, border `line`, dan backdrop `forest-deep` transparan. Dialog dibatasi tinggi viewport dan isi formulir dapat digulir di dalam dialog, sehingga tetap dapat digunakan di ponsel.
- **Urutan isian:** lokasi, kategori, deskripsi, tanggal observasi, foto opsional, persetujuan, lalu tombol kirim. Setiap kelompok memakai fieldset atau label yang jelas dan pesan bantuan singkat.
- **Pemilihan lokasi:** tombol `Pilih di peta` menutup dialog sementara dan mengaktifkan bar pilih lokasi di atas peta. Marker laporan memakai pin `clay` dengan border `cream`, dapat digeser, dan koordinat ditampilkan di formulir. Segmen OSM yang dipilih disorot dengan outline `clay`.
- **Status bukan warna saja:** status terpilih, jumlah foto, penghitung karakter, error validasi, dan status pengiriman selalu memakai teks, bukan hanya perubahan warna. Error field ditempatkan tepat di bawah kontrol terkait dan dihubungkan dengan `aria-describedby`.
- **Foto:** pratinjau foto tampil sebagai daftar berisi gambar kecil, nama berkas, ukuran, dan tombol `Hapus`. Tombol hapus memakai target sentuh minimal 44 px. Pengguna diberi tahu bahwa metadata kamera dan lokasi dihapus sebelum foto disimpan secara privat.
- **Persetujuan:** checkbox disertai penjelasan bahwa laporan membantu pemetaan aksesibilitas dan tidak otomatis menjadi verifikasi resmi. Ini menjaga kejujuran status `pending` sejak sebelum pengiriman.
- **Konfirmasi sukses:** panel sukses menampilkan judul yang dapat difokuskan, status `Menunggu peninjauan`, nomor referensi UUID, jumlah foto yang diproses, serta tombol `Kirim laporan lain` dan `Tutup`.
- **Konfirmasi buang perubahan:** menutup dialog yang sudah diisi menampilkan panel konfirmasi di bagian bawah dialog dengan pilihan `Lanjut mengisi` atau `Buang perubahan`. Fokus dipindahkan ke pilihan aman `Lanjut mengisi`.
- **Keyboard dan fokus:** dialog memakai elemen `<dialog>` native dengan `showModal()`, fokus awal ke judul, Escape menutup dialog atau keluar dari mode pilih lokasi, dan fokus dikembalikan ke tombol pembuka saat dialog ditutup. Semua kontrol memiliki target sentuh minimal 44 px.
- **Status pengiriman:** tombol kirim berubah menjadi `Mengirim laporan...` dengan spinner dan atribut `aria-busy`, lalu dinonaktifkan sampai respons selesai untuk mencegah pengiriman ganda.
- **Tanpa JavaScript:** halaman menampilkan pemberitahuan bahwa formulir memerlukan JavaScript. Bila formulir tetap dikirim tanpa JavaScript, server mengarahkan kembali ke `/peta` dengan banner konfirmasi atau kesalahan.
