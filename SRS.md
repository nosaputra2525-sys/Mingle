# Software Requirements Specification (SRS)

## MINGLE — Marketplace Layanan

| Metadata | Nilai |
|---|---|
| Jenis dokumen | SRS kondisi terpasang (as-built) |
| Versi dokumen | 1.0 |
| Tanggal | 29 Desember 2026 |
| Sistem | MINGLE |
| Status sistem yang dideskripsikan | Aplikasi web monolitik Laravel; konfigurasi lokal tersedia untuk Laragon dan akses LAN |

Dokumen ini menjelaskan perilaku yang terlihat pada source code, route, migrasi, konfigurasi, dan seeder proyek saat ini. Bagian **Belum tersedia / perlu keputusan** memisahkan fitur yang belum ditemukan di implementasi dari fitur yang sudah berjalan. SRS ini bukan janji kapasitas atau SLA produksi.

## 1. Pendahuluan

### 1.1 Tujuan

MINGLE menyediakan marketplace untuk menemukan dan memesan jasa. Customer bisa melihat jasa dan membuat pesanan. Provider mengelola profil, jasa, portofolio, dan pengerjaan pesanan. Admin memverifikasi provider, memoderasi jasa, memeriksa pembayaran, dan menangani laporan. Superadmin mengelola konfigurasi sistem dan role pengguna.

### 1.2 Ruang lingkup

Sistem mencakup:

- Situs publik: beranda, katalog, detail jasa, ulasan, dan pelaporan jasa.
- Pendaftaran dan login customer, provider, admin, dan superadmin melalui portal yang sesuai.
- Pengelolaan provider dan jasa dengan verifikasi dan moderasi.
- Pembuatan pesanan, pembayaran manual, pelacakan status, komplain, dan ulasan.
- Portofolio, media privat, dashboard, laporan, komisi, audit log, backup, dan konfigurasi pemeliharaan.

Sistem saat ini adalah aplikasi web yang dirender server menggunakan Laravel dan Blade. Tidak ditemukan route REST di `routes/api.php`, dan file tersebut tidak ada. Aplikasi bukan aplikasi native Android/iOS dan bukan frontend SPA yang memakai API sebagai antarmuka utama.

### 1.3 Istilah

| Istilah | Makna di dokumen |
|---|---|
| Customer | Pengguna yang mencari dan memesan jasa. Pesanan juga dapat dibuat tanpa akun. |
| Provider | Penyedia jasa dengan profil provider yang disetujui. |
| Admin | Petugas operasional yang menangani verifikasi, moderasi, pembayaran, komplain, dan laporan. |
| Superadmin | Pengelola sistem yang menangani role, aktivasi akun, konfigurasi, dan area sistem. |
| Jasa | Penawaran layanan provider yang memiliki kategori, harga, estimasi pengerjaan, dan status moderasi. |
| Kode pesanan | Identitas unik untuk melihat dan mengelola alur pesanan tanpa login customer. |
| Harga snapshot | Salinan harga dan judul jasa yang disimpan pada saat pesanan dibuat. |

## 2. Konteks produk dan ekosistem

### 2.1 Arsitektur konteks

```mermaid
flowchart LR
    Visitor[Browser pengunjung / customer]
    Provider[Browser provider]
    Staff[Browser admin / superadmin]
    App[Laravel 13<br/>Blade, route, controller, service]
    DB[(MySQL / MariaDB)]
    Files[(Penyimpanan media privat)]
    Mail[Mail transport<br/>log lokal / SMTP konfigurasi]
    Backup[Backup tool<br/>mysqldump, mysql, gzip, zip]

    Visitor -->|HTTP atau HTTPS| App
    Provider -->|HTTP atau HTTPS| App
    Staff -->|HTTP atau HTTPS| App
    App --> DB
    App --> Files
    App --> Mail
    Backup --> DB
    Backup --> Files
```

Browser mengakses Laravel. Laravel yang berkomunikasi dengan database dan penyimpanan file; browser HP tidak membuka koneksi langsung ke MySQL. CSS, JavaScript, dan font dibangun dengan Vite. Dalam mode build, aset diletakkan di `public/build`; dalam mode development, Vite menyediakan aset dan HMR.

### 2.2 Teknologi dan kondisi lingkungan yang ditemukan

| Komponen | Kondisi proyek |
|---|---|
| Bahasa dan framework backend | PHP 8.5.13, Laravel Framework 13.42.0 |
| Runtime frontend | Node.js 24.22.1 |
| Bundler | Vite 8.3.8, `laravel-vite-plugin` 3.2.1 |
| CSS | Tailwind CSS 4.3.5 melalui `@tailwindcss/vite` |
| Font | Inter dari `@fontsource-variable/inter` dan Instrument Sans melalui plugin font Vite |
| Database lokal | MySQL, host `127.0.0.1`, port `3306`, database `mingle` sesuai konfigurasi `.env` saat diperiksa |
| Lokalisasi dan waktu | Locale aplikasi Indonesia; timezone `Asia/Jakarta` |
| Email lokal | `MAIL_MAILER=log`; pesan email ditulis ke log lokal, bukan dikirim ke mailbox sungguhan |
| Queue | Driver default `database`; proses worker tidak otomatis dijalankan oleh server web |
| Penyimpanan media | Laravel local disk privat; file dilayani melalui route `/media/{media}` dengan pemeriksaan akses |
| Lingkungan pengembangan | Windows dengan Laragon. Server HP lokal memakai Laravel di port 8000; aset build tidak memerlukan port Vite terbuka |
| Paket Composer utama | Laravel Boost, Pail, PAO, Pint, Tinker, PHPUnit dan paket pengembangan terkait; dependency produksi utama adalah Laravel Framework dan Tinker |

Nilai rahasia dan kredensial database tidak dicantumkan di dokumen ini. Versi database server, target browser minimum, jumlah pengguna serentak, SLA, dan target performa produksi belum ditetapkan dalam proyek.

### 2.3 Batas sistem

- Komponen aplikasi utama berada di satu aplikasi Laravel; tidak ditemukan service backend terpisah.
- Route yang tersedia adalah route web berbasis session dan form. Tidak ada kontrak JSON API atau versi API.
- Pembayaran dicatat dan diverifikasi manual. Metode yang terdaftar adalah transfer bank, QRIS, dan e-wallet, tetapi integrasi payment gateway otomatis tidak ditemukan.
- Pengiriman email produksi membutuhkan konfigurasi SMTP atau mail transport lain. Pengaturan lokal saat ini menggunakan log.
- Backup terjadwal didefinisikan pada `routes/console.php` setiap hari pukul 02.00. Eksekusinya bergantung pada Laravel Scheduler yang dijalankan oleh OS atau proses scheduler.

## 3. Aktor dan hak akses

| Aktor | Hak dan tanggung jawab |
|---|---|
| Pengunjung | Melihat beranda, katalog, detail jasa, dan halaman menjadi provider; membuat pesanan tanpa akun; melacak pesanan dengan kode; mengajukan laporan jasa. |
| Customer | Semua kemampuan pengunjung; mendaftar dan login; mengakses riwayat pesanan setelah email terverifikasi; menyatakan pembayaran sudah ditransfer; mengajukan ulasan atau komplain pada pesanan yang dapat diakses dengan kode. |
| Provider | Login setelah akun aktif dan profil disetujui; mengelola profil, jasa, portofolio, pesanan miliknya, status pengerjaan, dan laporan pendapatan. |
| Admin | Mengelola provider, moderasi jasa, kategori, pembayaran, pesanan, komplain, laporan jasa, landing content, akun pengguna, analitik, dan audit. |
| Superadmin | Mengelola overview sistem, role pengguna, aktivasi akun, konfigurasi pemeliharaan, serta audit log. Hak akses tetap ditentukan oleh middleware dan service, bukan hanya tampilan menu. |

Pendaftaran publik membuat role customer. Halaman `/jadi-penyedia` tersedia sebagai halaman informasi; proses membuat calon provider dilakukan melalui area Admin. Provider harus disetujui dan aktif untuk masuk ke portalnya.

## 4. Alur utama sistem

1. Admin membuat calon provider. Setelah profil disetujui, sistem mengirim tautan untuk provider menyiapkan password melalui mail transport yang dikonfigurasi.
2. Provider terverifikasi mengisi profil dan mengajukan jasa. Jasa baru masuk status menunggu moderasi.
3. Admin menyetujui jasa; jasa terbit di katalog dan dapat dipesan.
4. Customer memilih jasa dan mengirim nama, kontak, email, detail pekerjaan, dan deadline. Sistem membuat kode pesanan, snapshot harga/judul/provider, status awal, payment pending, dan log status.
5. Customer membayar di luar sistem dengan metode yang tersedia, lalu menandai sudah transfer. Admin memeriksa pembayaran dan mencatat lunas atau gagal.
6. Setelah pembayaran lunas, provider dapat menerima pesanan dan memperbarui status pengerjaan. Customer atau pengunjung yang memiliki kode dapat melacak timeline pesanan.
7. Setelah pesanan selesai, customer dapat memberi satu ulasan. Komplain dapat diajukan melalui halaman pesanan; Admin menindaklanjutinya.

## 5. Persyaratan fungsional

Persyaratan berikut menjelaskan fungsi yang telah ditemukan di implementasi.

### 5.1 Situs publik dan katalog

- **FR-01** Sistem harus menyediakan beranda publik, katalog, halaman kategori, dan detail jasa.
- **FR-02** Sistem harus mendukung pencarian/filter katalog, kategori, harga, rating, pengurutan, dan paginasi. Katalog dipaginasi sembilan item per halaman sesuai dokumentasi fitur proyek.
- **FR-03** Sistem harus menampilkan provider, deskripsi jasa, harga, estimasi waktu, media, dan ulasan yang tersedia pada detail jasa.
- **FR-04** Sistem harus membatasi katalog dan detail pemesanan pada jasa yang dapat dipesan, yaitu jasa berstatus terbit milik provider aktif dan terverifikasi.
- **FR-05** Pengunjung harus dapat melaporkan jasa dengan alasan dan deskripsi. Laporan masuk ke antrean Admin.

### 5.2 Akun dan autentikasi

- **FR-06** Sistem harus menyediakan pendaftaran customer dengan nama, email unik, password terkonfirmasi, dan nomor kontak opsional.
- **FR-07** Sistem harus menyediakan portal login customer (`/masuk`), provider (`/provider/masuk`), dan Admin/Superadmin (`/admin/masuk`). Kredensial salah, akun yang tidak ada, atau portal yang salah memberikan pesan umum agar keberadaan akun tidak mudah ditebak.
- **FR-08** Sistem harus mendukung verifikasi email, pengiriman ulang tautan verifikasi, permintaan reset password, dan penggantian password lewat token.
- **FR-09** Sistem harus mengarahkan pengguna ke area sesuai role serta menolak akses role yang tidak cocok melalui pemeriksaan server.
- **FR-10** Sistem harus memeriksa status aktif akun. Provider juga harus memiliki profil dengan status verifikasi disetujui sebelum login berhasil.

### 5.3 Provider dan jasa

- **FR-11** Admin harus dapat mencatat calon provider, menyetujui atau menolak profil, dan mengaktifkan atau menonaktifkan akun provider yang telah disetujui.
- **FR-12** Provider harus dapat mengelola nama tampilan, tipe provider, universitas/NIM yang relevan, bio, keahlian, kontak, dan foto profil.
- **FR-13** Provider harus dapat membuat, memperbarui, menonaktifkan, mengaktifkan kembali, mengajukan ulang, dan mengarsipkan jasa miliknya.
- **FR-14** Form jasa harus memvalidasi kategori aktif, judul 5–150 karakter, deskripsi 20–3000 karakter, harga Rp1.000–Rp100.000.000, dan estimasi 1–90 hari.
- **FR-15** Admin harus dapat menyetujui, meminta revisi, menolak, menonaktifkan, dan mengaktifkan kembali jasa.
- **FR-16** Perubahan sensitif pada jasa yang telah terbit, yaitu judul, deskripsi, atau kategori, harus mengembalikan jasa ke antrean moderasi.
- **FR-17** Provider harus dapat mengelola item portofolio, urutan tampil, dan pengarsipan item.

### 5.4 Pesanan, pembayaran, dan pelacakan

- **FR-18** Customer login atau pengunjung harus dapat memesan jasa terbit menggunakan nama, kontak, email, deskripsi pekerjaan, dan deadline.
- **FR-19** Sistem harus menentukan kode pesanan, harga, judul jasa, dan provider dari data server. Input browser tidak boleh menjadi sumber harga atau status pesanan.
- **FR-20** Sistem harus membuat satu payment pending untuk satu pesanan dan menyimpan timeline perubahan status.
- **FR-21** Customer harus dapat menyatakan telah melakukan transfer. Tindakan ini tidak otomatis menandai pembayaran lunas.
- **FR-22** Admin harus dapat menandai pembayaran terverifikasi atau gagal, mencatat metode, referensi transaksi, catatan, waktu, dan petugas yang memverifikasi.
- **FR-23** Sistem harus menampilkan petunjuk rekening/metode pembayaran yang dikonfigurasi dan halaman pelacakan berdasarkan kode pesanan.
- **FR-24** Provider harus dapat melihat dan memperbarui pesanan miliknya, termasuk menerima, menolak, memulai pengerjaan, dan menandai selesai sesuai transisi yang sah.
- **FR-25** Customer harus dapat melihat riwayat pesanan tertaut pada akunnya dan memesan kembali dari area customer.
- **FR-26** Sistem harus menghitung komisi platform setelah pembayaran diverifikasi serta menyediakan ringkasan pendapatan provider dan unduhan CSV.

### 5.5 Ulasan, komplain, dan moderasi konten

- **FR-27** Customer hanya boleh memberi ulasan pada pesanan selesai dan hanya satu ulasan per pesanan. Rating harus berada pada rentang 1–5; komentar opsional.
- **FR-28** Customer yang memiliki kode pesanan harus dapat mengirim komplain pada pesanan. Admin dapat memproses dan menyelesaikan komplain dengan catatan resolusi.
- **FR-29** Admin harus dapat meninjau, menyelesaikan, atau menolak laporan jasa publik.
- **FR-30** Sistem harus membatasi tampilan data sensitif. Informasi kontak customer hanya terlihat oleh provider pemilik pesanan; email/kontak customer tidak ditampilkan pada halaman pelacakan publik; NIM dan kontak provider tidak ditampilkan di halaman publik.

### 5.6 Admin dan pengelolaan sistem

- **FR-31** Admin harus dapat mengelola kategori aktif, mengatur urutan kategori, serta menangani laporan layanan.
- **FR-32** Admin harus dapat mengelola akun pengguna, melihat daftar pesanan, pembayaran, komisi, komplain, laporan, dan statistik/analitik.
- **FR-33** Admin harus dapat mengubah konten landing page melalui area pengelolaan landing.
- **FR-34** Superadmin harus dapat mengubah role dan status aktif pengguna serta mengaktifkan atau menonaktifkan mode pemeliharaan.
- **FR-35** Sistem harus mencatat tindakan penting seperti autentikasi, pesanan, moderasi, pembayaran, perubahan akun, dan backup ke audit log.
- **FR-36** Sistem harus menyediakan perintah backup dan restore database. Backup dapat menyertakan file media; restore harus memvalidasi nama berkas dan isi arsip sebelum memprosesnya.

## 6. Aturan bisnis dan status

### 6.1 Status objek

| Objek | Status yang tersedia | Aturan penting |
|---|---|---|
| Verifikasi provider | `pending`, `approved`, `rejected` | Provider hanya dapat login jika disetujui dan akun aktif. |
| Jasa | `pending`, `published`, `rejected`, `revision`, `inactive`, `archived` | Jasa baru tidak publik sebelum disetujui. |
| Pesanan | `menunggu`, `diterima`, `dikerjakan`, `selesai`, `ditolak`, `dibatalkan` | Status akhir tidak dapat diubah lagi. Pesanan hanya dapat diterima setelah pembayaran lunas. |
| Pembayaran | `pending`, `paid`, `failed`, `expired`, `cancelled` | Klaim customer bukan verifikasi. Enum `expired` tersedia, tetapi otomasi kadaluwarsa tidak ditemukan pada alur aplikasi. |
| Komplain | `baru`, `diproses`, `selesai` | Admin menangani dan dapat menyimpan catatan resolusi. |
| Laporan jasa | `pending`, `reviewing`, `resolved`, `rejected` | Admin meninjau lalu menyelesaikan atau menolak. |

Transisi pesanan yang diizinkan adalah:

```text
menunggu -> diterima | ditolak | dibatalkan
diterima -> dikerjakan | dibatalkan
dikerjakan -> selesai | dibatalkan
```

Penolakan atau pembatalan membutuhkan alasan minimal lima karakter. Jika pembayaran telah lunas, komisi dibatalkan/di-void; pengembalian dana dilakukan manual di luar aplikasi.

### 6.2 Aturan bisnis utama

- Harga dan judul jasa disalin ke pesanan saat dibuat; perubahan harga jasa tidak mengubah pesanan lama.
- Pesanan dapat dibuat oleh guest. Pesanan hanya tertaut ke akun customer jika pengguna login memiliki role customer dan email telah diverifikasi.
- Setiap pesanan memiliki kode unik dan satu catatan payment. Referensi pembayaran, jika diisi, harus unik.
- Komisi awal platform adalah 300 basis point (3%). Komisi serta pendapatan bersih provider disimpan saat pembayaran diverifikasi; perubahan rate berikutnya tidak menghitung ulang transaksi lama.
- Provider hanya dapat mengakses jasa, pesanan, dan portofolionya. Pemeriksaan kepemilikan dilakukan di server.
- Mode pemeliharaan menolak pembuatan pesanan baru.
- Seed data demo hanya dijalankan di lingkungan non-production. Password demo berasal dari environment dan tidak disimpan sebagai password literal di repository.

## 7. Data dan penyimpanan

| Entitas/tabel | Fungsi data |
|---|---|
| `users` | Identitas, email, password hash, kontak, role, status aktif, waktu login, dan verifikasi email. |
| `provider_profiles` | Tipe provider, identitas akademik bila relevan, bio, keahlian, status verifikasi, reviewer, kontak, dan foto. |
| `categories` | Nama, slug, deskripsi, ikon, warna, urutan, dan status aktif. |
| `services` | Provider, kategori, judul, slug, deskripsi, harga, satuan, estimasi hari, status moderasi, dan alasan moderasi. |
| `media` | Metadata unggahan, pemilik uploader, lokasi private disk, MIME type, ukuran, dan teks alternatif. |
| `portfolio_items` | Item portofolio provider, relasi jasa/media, keterangan, urutan, dan waktu arsip. |
| `orders` | Kode unik, relasi jasa/provider/customer, snapshot jasa dan harga, data pemesan, detail kerja, deadline, dan status. |
| `order_status_logs` | Riwayat status, pelaku, catatan, dan waktu perubahan. |
| `payments` | Satu payment per order, nominal, metode, status, referensi, waktu klaim/lunas, petugas, dan catatan. |
| `commissions` | Rate, nilai komisi, nilai bersih provider, status, dan waktu pencatatan. |
| `reviews` | Satu ulasan per order, relasi jasa, rating, komentar, dan waktu. |
| `complaints` | Order terkait, deskripsi, status, petugas, dan catatan resolusi. |
| `service_reports` | Jasa, alasan laporan, identitas pelapor yang disamarkan/hash, deskripsi, status, petugas, dan catatan. |
| `site_settings` | Pengaturan konten atau operasional berbentuk key-value. |
| `audit_logs` | Aktor, aksi, tipe/ID entitas, deskripsi, hash IP, dan waktu. |
| Tabel framework | Cache, queue, reset password, session, dan tabel migrasi Laravel sesuai konfigurasi driver. |

Data relasional menggunakan foreign key, unique constraint, indeks status, transaksi database, dan row lock pada alur pembayaran/status untuk menjaga konsistensi. Riwayat pesanan dan pembayaran tidak bergantung pada harga jasa yang terus berubah.

## 8. Antarmuka eksternal

### 8.1 Antarmuka pengguna

Antarmuka diakses dari browser desktop atau HP. Route utama yang tersedia:

| Area | Route contoh |
|---|---|
| Publik | `/`, `/katalog`, `/jasa/{slug}`, `/jadi-penyedia`, `/lacak` |
| Pesanan publik | `/jasa/{slug}/pesan`, `/pesanan/{kode}`, `/pesanan/{kode}/transfer`, `/ulasan`, `/komplain` |
| Customer | `/masuk`, `/daftar`, `/akun` |
| Provider | `/provider/masuk`, `/provider`, `/provider/profil`, `/provider/jasa`, `/provider/pesanan`, `/provider/pendapatan`, `/provider/portofolio` |
| Admin | `/admin/masuk`, `/admin`, `/admin/provider`, `/admin/jasa`, `/admin/pesanan`, `/admin/pembayaran`, `/admin/komisi`, `/admin/komplain`, `/admin/laporan` |
| Superadmin | `/sistem`, `/sistem/pengguna`, `/sistem/konfigurasi`, `/audit-log` |

Form web memakai session Laravel, validasi server, dan proteksi CSRF. Route-route tersebut bukan endpoint API untuk aplikasi mobile pihak ketiga.

### 8.2 Integrasi dan dependensi eksternal

- **MySQL/MariaDB**: sumber data utama; dalam konfigurasi lokal koneksi berasal dari backend Laravel ke `127.0.0.1:3306`.
- **Mail**: Laravel Mail mendukung transport yang tersedia pada konfigurasi. Mail lokal saat ini memakai `log`; SMTP produksi belum dapat dianggap siap tanpa kredensial dan verifikasi.
- **Media**: file disimpan private. Gambar JPEG/PNG/WebP maksimum 2 MB dan dibatasi 20 juta piksel; gambar di-decode, di-resize hingga sisi maksimum 1600 px, lalu di-encode ulang. Video layanan menerima format MP4/WebM/QuickTime/M4V hingga 50 MB.
- **Backup MySQL**: membutuhkan executable `mysqldump` dan `mysql`; ZIP file media membutuhkan ekstensi PHP ZipArchive.
- **PHP GD dan fileinfo**: dibutuhkan untuk validasi dan pemrosesan gambar.

## 9. Persyaratan nonfungsional

- **NFR-01 Keamanan akses**: route terproteksi harus memeriksa autentikasi, role, status aktif, dan kepemilikan data di server.
- **NFR-02 Proteksi autentikasi**: login membatasi 5 percobaan per kombinasi email, IP, dan portal selama 60 detik, serta 20 percobaan per email per jam. Route memiliki throttle tambahan; pendaftaran, tracking, order, laporan, dan reset password juga dibatasi.
- **NFR-03 Privasi**: password disimpan sebagai hash; pesan login tidak mengungkap apakah akun/email ada; informasi kontak customer dan identitas provider tidak ditampilkan ke publik sebagaimana aturan akses di FR-30.
- **NFR-04 Keamanan web**: seluruh route web memakai middleware security headers. Di environment production, HSTS/CSP dan pengamanan cookie session diaktifkan; HTTPS harus tersedia pada server deployment.
- **NFR-05 Integritas transaksi**: perubahan pembayaran, order, dan komisi berjalan dalam transaksi database dan memakai row lock pada operasi kritis.
- **NFR-06 Keamanan file**: jenis file ditentukan dari isi berkas, nama disamarkan, media privat, serta file disajikan melalui controller dengan header pembatasan.
- **NFR-07 Auditabilitas**: aksi operasional penting direkam dengan identitas aktor, entitas, keterangan, waktu, dan hash IP jika tersedia.
- **NFR-08 Bahasa/waktu**: antarmuka dan data lokal mengikuti Indonesia dan zona waktu Asia/Jakarta.
- **NFR-09 Backup**: sistem memiliki perintah backup terkompresi dan restore; retensi default 14 berkas. Backup yang hanya disimpan pada server yang sama belum memenuhi pemulihan bencana.
- **NFR-10 Kinerja**: katalog dan daftar operasional menggunakan paginasi. Target waktu respons, kapasitas concurrent user, dan batas ukuran database produksi belum ditentukan.
- **NFR-11 Kompatibilitas jaringan lokal**: untuk akses HP pada Wi-Fi yang sama, Laravel harus bind ke `0.0.0.0`; `APP_URL` harus sesuai IPv4 laptop; firewall Windows harus mengizinkan port aplikasi pada profil Private. Build mode menyajikan CSS/JS dari port aplikasi, sedangkan mode dev juga membutuhkan port Vite.

## 10. Validasi dan kriteria penerimaan

Implementasi dianggap memenuhi alur inti bila kondisi berikut dapat diamati:

1. Pengunjung dapat membuka katalog, membuka jasa terbit, lalu membuat pesanan dengan kode unik.
2. Jasa pending tidak muncul sebagai jasa yang dapat dipesan; jasa hanya terbit setelah tindakan moderasi Admin.
3. Customer dapat menandai transfer, tetapi pesanan tidak dianggap lunas sampai Admin memverifikasi pembayaran.
4. Provider hanya mengakses data miliknya; provider lain mendapat respons tidak ditemukan atau ditolak.
5. Pesanan tidak dapat berpindah ke status di luar alur yang ditentukan; penerimaan pesanan memerlukan pembayaran lunas.
6. Ulasan hanya dapat dibuat untuk pesanan selesai dan tidak dapat diduplikasi untuk satu pesanan.
7. Customer publik dapat melacak pesanan lewat kode tanpa melihat email atau nomor kontak.
8. Aset CSS/JS pada mode build dilayani melalui host aplikasi dan tidak bergantung pada alamat Vite development yang lama.
9. Pendaftaran, login, reset password, verifikasi email, pembayaran, moderasi, dan perubahan sistem memiliki validasi/otorisasi server.
10. Backup dapat diverifikasi sebelum restore dan nama berkas restore tidak dapat keluar dari folder backup melalui path traversal.

Repositori memiliki test unit dan feature untuk area autentikasi, pemesanan, pembayaran, moderasi, upload, keamanan, backup, dan area role. Dokumen ini tidak menyatakan seluruh suite sudah dijalankan pada revisi dokumen ini.

## 11. Kondisi operasional dan batasan yang belum tersedia

| Area | Kondisi sekarang |
|---|---|
| API publik | Tidak ada route `api.php` atau kontrak API versioned yang ditemukan. |
| Pembayaran otomatis | Tidak ada payment gateway/webhook/reconciliation otomatis; transfer diverifikasi manual. |
| Refund | Tidak ada proses refund otomatis. Pesanan lunas yang dibatalkan memerlukan tindak lanjut manual di luar sistem. |
| Onboarding provider | Tidak ada pendaftaran provider mandiri melalui route POST publik. Admin mencatat dan mengelola calon provider. |
| Email produksi | Belum terverifikasi. Transport lokal adalah log; SMTP perlu diisi dan diuji. |
| Scheduler | Jadwal backup ada, tetapi tidak berjalan kecuali scheduler OS/proses Laravel dijalankan. |
| Backup media | Database dibackup terjadwal. Menyertakan file media tersedia sebagai opsi perintah dan membutuhkan ZipArchive. |
| Deployment | Konfigurasi produksi, domain, TLS, process manager, firewall server, monitoring, dan lokasi backup eksternal belum ditetapkan di SRS ini. |
| Kapasitas/performa | Tidak ada angka target resmi untuk pengguna serentak, response time, availability, atau recovery time. |
| Ketersediaan perangkat | Fitur gambar membutuhkan GD/fileinfo; restore/backup tertentu membutuhkan utilitas database/ZipArchive. |

## 12. Risiko dan keputusan lanjutan

Hal berikut perlu keputusan pemilik produk sebelum sistem diperlakukan sebagai layanan produksi:

1. Apakah dibutuhkan REST API untuk aplikasi native atau integrasi eksternal, dan siapa konsumennya?
2. Apakah pembayaran tetap manual atau akan memakai gateway? Siapa yang memproses refund?
3. Apakah provider harus mendaftar sendiri, atau onboarding tetap dikelola Admin?
4. SMTP, domain HTTPS, kebijakan password, retention audit, dan lokasi backup di luar server perlu ditentukan.
5. Tetapkan browser minimum, target respons, jumlah pengguna serentak, availability, RPO/RTO, dan kebijakan pemulihan.

## Lampiran A. Struktur source code

| Lokasi | Tanggung jawab utama |
|---|---|
| `routes/web.php` | Route web publik, auth, customer, provider, admin, dan superadmin. |
| `app/Http/Controllers` | Orkestrasi request dan response per area. |
| `app/Http/Requests` | Validasi request autentikasi, pesanan, profil, jasa, ulasan, laporan, dan portofolio. |
| `app/Services` | Aturan transaksi bisnis, moderasi, pembayaran, tracking, upload, laporan, dan backup. |
| `app/Models` | Entitas Eloquent dan relasi data. |
| `app/Enums` | Role dan status provider, jasa, order, payment, komplain, dan laporan. |
| `database/migrations` | Struktur database dan perubahan skema. |
| `database/seeders` | Kategori, setting situs, dan data demo non-production. |
| `resources/views` | Antarmuka Blade untuk publik dan dashboard role. |
| `resources/css`, `resources/js`, `vite.config.js` | Style, interaksi browser, dan bundling aset. |
| `app/Console/Commands`, `routes/console.php` | Perintah keamanan, backup/restore, dan jadwal backup. |
