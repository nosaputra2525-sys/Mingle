# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)
# MINGLE — Marketplace Jasa

**Tagline:** Connect. Collaborate. Grow.  
**Versi Dokumen:** 2.1  
**Status:** Draft revisi untuk disepakati dan menjadi acuan pengembangan  
**Jenis Sistem:** Aplikasi web marketplace jasa digital dan non-digital  
**Tahap:** MVP / Pilot  
**Teknologi yang direncanakan:** Laravel, Blade, Tailwind CSS, JavaScript, MySQL  
**Wilayah awal:** Bandung  
**Penyusun:** Kelompok 13 — Aisma Haidy Putri, Nosa Putra, Lulu Aeni Salsabila

---

# RIWAYAT PERUBAHAN

| Versi | Ringkasan Perubahan |
|---|---|
| 1.0 | Draft awal kebutuhan perangkat lunak MINGLE berdasarkan proposal startup. |
| 2.0 | Penyesuaian onboarding provider melalui Google Form, customer tanpa akun, provider mahasiswa dan non-mahasiswa, sistem pembayaran sederhana, komisi, laporan, serta kebutuhan backend. |
| 2.1 | Perubahan positioning menjadi marketplace jasa digital dan non-digital, penambahan kategori jasa fleksibel, kebijakan layanan diperbolehkan dan dilarang, moderasi layanan, pelaporan layanan, serta penyesuaian entitas data, API, Use Case, Activity Diagram, dan kriteria penerimaan. |

---

# 1. PENDAHULUAN

## 1.1 Tujuan Dokumen

Dokumen Software Requirements Specification (SRS) ini menjadi acuan utama dalam pengembangan sistem MINGLE.

SRS menjelaskan:

- Tujuan dan ruang lingkup sistem.
- Karakteristik pengguna.
- Kebutuhan fungsional.
- Kebutuhan nonfungsional.
- Hak akses setiap role.
- Aturan bisnis.
- Kebijakan layanan.
- Rancangan entitas data.
- Kebutuhan API dan backend.
- Kebutuhan antarmuka.
- Kriteria penerimaan.
- Keamanan dan privasi.
- Tahapan pengembangan.

Seluruh rancangan **Business Flow, Use Case, Activity Diagram, ERD, Database, API, Backend, UI/UX, dan Testing** harus diturunkan dari SRS ini.

Jika terjadi perubahan kebutuhan, perubahan tersebut harus dicatat dan ditinjau sebelum diimplementasikan agar tidak menimbulkan konflik antarbagian sistem.

## 1.2 Latar Belakang

MINGLE merupakan marketplace jasa yang mempertemukan penyedia jasa dengan pelanggan melalui platform berbasis web.

MINGLE menyediakan ruang bagi penyedia jasa untuk menawarkan berbagai jenis layanan, baik digital maupun non-digital. Layanan tersebut dapat mencakup bidang akademik, kreativitas, kebersihan, pengantaran, bantuan aktivitas sehari-hari, dan kategori lain yang diperbolehkan oleh kebijakan platform.

Pada tahap awal, MINGLE memprioritaskan mahasiswa sebagai penyedia jasa. Namun, sistem dirancang agar dapat menerima penyedia jasa dari kalangan non-mahasiswa atau masyarakat umum.

Pelanggan MINGLE dapat berasal dari mahasiswa, dosen, UMKM, maupun masyarakat umum.

MINGLE dirancang untuk memberikan kanal yang lebih terstruktur bagi penyedia jasa dibandingkan penggunaan grup WhatsApp, Instagram, atau media informal lainnya. Pelanggan dapat mencari jasa, membandingkan informasi layanan, melihat profil dan portofolio penyedia, melakukan pemesanan tanpa membuat akun, menerima kode pesanan, melakukan pembayaran, serta melacak status pesanan.

Untuk menjaga kualitas dan keamanan marketplace, setiap jasa yang diajukan provider harus melalui pemeriksaan Admin sebelum dipublikasikan. MINGLE juga menyediakan mekanisme pelaporan agar layanan yang telah diterbitkan dapat ditinjau kembali apabila ditemukan indikasi pelanggaran.

MINGLE menggunakan model komisi platform sebesar **3% dari harga jasa**, sehingga penyedia memperoleh **97% dari harga jasa**, dengan ketentuan pembayaran dan pengelolaan transaksi mengikuti tahap operasional yang diterapkan.

## 1.3 Tujuan Sistem

MINGLE bertujuan untuk:

1. Menyediakan marketplace jasa digital dan non-digital yang mudah digunakan.
2. Memprioritaskan mahasiswa sebagai penyedia jasa pada tahap awal.
3. Mendukung penyedia jasa dari kalangan mahasiswa maupun non-mahasiswa.
4. Menyediakan mekanisme onboarding provider yang dapat divalidasi Admin.
5. Memungkinkan pelanggan memesan jasa tanpa membuat akun.
6. Menyediakan katalog jasa berdasarkan kategori yang fleksibel.
7. Menampilkan profil dan portofolio penyedia.
8. Menyediakan mekanisme moderasi dan persetujuan jasa.
9. Menyediakan fasilitas pelaporan layanan.
10. Mencatat setiap pesanan menggunakan kode pesanan unik.
11. Menyediakan pelacakan status pesanan.
12. Mencatat pembayaran dan transaksi secara terstruktur.
13. Menghitung komisi dan pendapatan penyedia.
14. Menyediakan laporan untuk Provider dan Admin.
15. Menjaga keamanan data dan akses sistem.
16. Menyediakan fondasi sistem yang dapat dikembangkan menjadi marketplace yang lebih luas.

## 1.4 Ruang Lingkup

### 1.4.1 Dalam Ruang Lingkup MVP

**A. Sisi Publik dan Customer**

- Landing page.
- Katalog jasa.
- Kategori jasa.
- Pencarian jasa.
- Filter jasa.
- Detail jasa.
- Profil penyedia.
- Portofolio penyedia.
- Form pemesanan tanpa login.
- Pembuatan kode pesanan.
- Informasi pembayaran.
- Pelacakan pesanan menggunakan kode.
- Informasi status pesanan.
- Review dan rating setelah pesanan selesai.
- Pelaporan layanan.

**B. Provider / Penyedia Jasa**

- Onboarding melalui Google Form.
- Validasi provider oleh Admin.
- Aktivasi akun provider.
- Login dan logout.
- Pemulihan password.
- Dashboard provider.
- Pengelolaan profil.
- Pengelolaan portofolio.
- Pengajuan jasa digital maupun non-digital.
- Pengelolaan jasa.
- Melihat status moderasi jasa.
- Pengelolaan pesanan.
- Perubahan status pesanan.
- Informasi pembayaran.
- Rekap pendapatan.
- Laporan transaksi.

**C. Admin**

- Login.
- Validasi provider.
- Aktivasi dan penonaktifan akun provider.
- Persetujuan jasa.
- Penolakan jasa dan pemberian alasan.
- Peninjauan ulang jasa.
- Penonaktifan jasa.
- Pengelolaan kategori.
- Penanganan laporan layanan.
- Monitoring pesanan.
- Monitoring pembayaran.
- Pengelolaan komisi.
- Penanganan komplain.
- Pengelolaan konten landing page.
- Laporan transaksi.
- Laporan provider.
- Laporan jasa.
- Laporan komisi.
- Audit log.

**D. Superadmin / Dev**

Superadmin/Dev merupakan role internal yang digunakan untuk kebutuhan pengelolaan sistem.

Ruang lingkupnya mengikuti kebutuhan teknis, antara lain:

- Pengelolaan role.
- Pengelolaan hak akses.
- Konfigurasi sistem.
- Monitoring sistem.
- Maintenance.
- Audit.
- Kebutuhan teknis lain yang tidak diberikan kepada Admin biasa.

Superadmin/Dev tidak boleh memiliki fitur bisnis tambahan yang tidak memiliki kebutuhan operasional yang jelas.

### 1.4.2 Di Luar Ruang Lingkup MVP

Fitur berikut belum menjadi prioritas MVP:

- Akun Customer.
- Aplikasi mobile native.
- Internal chat.
- Integrasi sistem akademik kampus.
- Escrow.
- Refund otomatis.
- Sistem pembayaran kompleks.
- Otomatisasi WhatsApp.
- Fitur AI.
- Integrasi marketplace eksternal.
- Sistem pencairan dana otomatis.

Fitur tersebut dapat dimasukkan sebagai Future Development apabila kebutuhan bisnis telah tervalidasi.

## 1.5 Definisi

**Customer**  
Pengguna yang mencari dan memesan jasa tanpa membuat akun.

**Provider / Penyedia Jasa**  
Pihak yang menawarkan jasa melalui MINGLE.

**Student Provider**  
Penyedia jasa yang berasal dari kalangan mahasiswa.

**Non-Student Provider**  
Penyedia jasa dari masyarakat umum/non-mahasiswa.

**Admin**  
Pengelola operasional MINGLE yang melakukan validasi provider, approval jasa, monitoring transaksi, moderasi layanan, dan pengelolaan laporan.

**Superadmin/Dev**  
Pengelola sistem dengan hak akses teknis dan administratif tingkat tinggi.

**Jasa**  
Layanan digital maupun non-digital yang ditawarkan provider melalui MINGLE.

**Kategori Jasa**  
Pengelompokan layanan berdasarkan jenis atau kebutuhan layanan.

**Moderasi Jasa**  
Proses pemeriksaan layanan oleh Admin untuk menentukan apakah jasa dapat dipublikasikan, perlu diperbaiki, ditolak, atau dinonaktifkan.

**Laporan Layanan**  
Informasi atau pengaduan mengenai jasa yang diduga melanggar kebijakan MINGLE.

**Portofolio**  
Contoh hasil pekerjaan atau pengalaman provider yang digunakan untuk memberikan gambaran kemampuan penyedia.

**Order/Pesanan**  
Permintaan customer terhadap suatu jasa.

**Order Code/Kode Pesanan**  
Kode unik yang digunakan customer untuk mengakses informasi pesanan.

**Payment**  
Data pembayaran yang berkaitan dengan suatu pesanan.

**Commission/Komisi**  
Bagian pendapatan platform yang dihitung berdasarkan harga jasa.

**Provider Net Income**  
Pendapatan provider setelah dikurangi komisi platform.

---

# 2. GAMBARAN UMUM SISTEM

## 2.1 Aktor Sistem

MINGLE memiliki empat aktor utama:

1. Customer.
2. Provider.
3. Admin.
4. Superadmin/Dev.

### Customer

Customer tidak memiliki akun.

Customer dapat:

- Melihat katalog.
- Mencari dan memfilter jasa.
- Melihat detail jasa.
- Melihat profil provider.
- Membuat pesanan.
- Melakukan pembayaran.
- Mendapatkan kode pesanan.
- Melacak pesanan.
- Memberikan review.
- Melaporkan layanan.

### Provider

Provider memiliki akun yang dibuat atau diaktifkan setelah proses onboarding dan validasi oleh Admin.

Provider dapat:

- Login.
- Mengelola profil.
- Mengelola jasa.
- Mengelola portofolio.
- Mengajukan jasa untuk dimoderasi.
- Melihat hasil moderasi.
- Menerima pesanan.
- Memperbarui status pesanan.
- Melihat pendapatan.
- Melihat laporan transaksi.

### Admin

Admin mengelola operasional marketplace.

Admin dapat:

- Memvalidasi provider.
- Mengaktifkan provider.
- Menyetujui atau menolak jasa.
- Meminta perbaikan jasa.
- Menonaktifkan jasa.
- Mengelola kategori.
- Meninjau laporan layanan.
- Memonitor order.
- Mencatat pembayaran.
- Mengelola komisi.
- Menangani komplain.
- Melihat laporan.
- Mengelola konten platform.

### Superadmin/Dev

Superadmin/Dev menangani pengelolaan sistem tingkat tinggi dan kebutuhan teknis.

## 2.2 Onboarding Provider

Provider **tidak melakukan registrasi akun secara langsung melalui website pada tahap MVP**.

Alur onboarding:

**Instagram/TikTok MINGLE → Google Form → Data masuk → Admin melakukan validasi → Admin menyetujui provider → Akun provider dibuat/diaktifkan → Provider menerima akses login → Provider melengkapi profil → Provider mengajukan jasa.**

Google Form menjadi kanal awal untuk memperoleh data calon provider.

Detail struktur Google Form tidak ditentukan dalam SRS ini dan dapat dikembangkan sesuai kebutuhan operasional.

Sistem website bertanggung jawab terhadap provider yang sudah melewati proses validasi dan diberikan akun.

## 2.3 Fokus Provider

MINGLE pada tahap awal memprioritaskan provider mahasiswa.

Namun, struktur sistem tidak boleh mengunci provider hanya sebagai mahasiswa.

Provider memiliki tipe:

- `student`
- `non_student`

Fokus rekrutmen MVP:

**Mahasiswa → Kampus/komunitas → Bandung → Ekspansi provider non-mahasiswa sesuai hasil validasi.**

## 2.4 Cakupan dan Kategori Layanan

MINGLE menerima jasa digital maupun non-digital.

Kategori awal yang dapat diterapkan:

| Kategori | Contoh Layanan |
|---|---|
| Akademik dan Edukasi | Bimbingan belajar, tutor, konsultasi materi, proofreading, pendampingan akademik |
| Digital dan Kreatif | Desain grafis, editing video, fotografi, pembuatan website, pengelolaan media sosial |
| Kebersihan dan Rumah Tangga | Membersihkan kos, merapikan kamar, pekerjaan rumah ringan |
| Pengantaran dan Titip | Jastip, kurir makanan, pengantaran barang, pengambilan pesanan |
| Kebutuhan Kampus | Bantuan persiapan acara, pengambilan barang, antrean, aktivitas kampus yang diperbolehkan |
| Bantuan Personal | Bantuan pindahan, pembelian kebutuhan, pekerjaan ringan lainnya |
| Kategori Lainnya | Jasa yang belum masuk kategori tersedia dan memenuhi kebijakan MINGLE |

Kategori tidak bersifat permanen. Admin dapat menambah, mengubah, atau menonaktifkan kategori sesuai kebutuhan.

Sistem menggunakan pengelolaan kategori secara dinamis agar penambahan jenis layanan tidak mengharuskan perubahan struktur utama database.

## 2.5 Kebijakan Layanan

### 2.5.1 Layanan yang Diperbolehkan

Provider dapat mengajukan layanan selama layanan tersebut:

- Tidak melanggar hukum dan peraturan yang berlaku.
- Tidak membahayakan keselamatan orang lain.
- Tidak mengandung penipuan atau pemalsuan.
- Tidak melanggar hak dan privasi pihak lain.
- Tidak mengandung eksploitasi atau tindakan merugikan.
- Tidak bertentangan dengan kebijakan platform.

### 2.5.2 Layanan yang Dilarang

MINGLE melarang layanan yang melibatkan:

1. Aktivitas kriminal atau tindakan melanggar hukum.
2. Penipuan, pemalsuan dokumen, dan manipulasi data.
3. Joki tugas, skripsi, ujian, atau pekerjaan akademik yang menggantikan tanggung jawab pribadi pelanggan.
4. Joki absensi atau tindakan pemalsuan kehadiran.
5. Peretasan ilegal, pencurian data, dan penyalahgunaan akses sistem.
6. Penjualan barang terlarang atau jasa yang mendukung tindak kejahatan.
7. Ancaman, kekerasan, intimidasi, dan pelecehan.
8. Aktivitas yang membahayakan keselamatan atau merugikan pihak lain.
9. Layanan lain yang dinilai bertentangan dengan hukum dan kebijakan MINGLE.

Daftar tersebut menjadi dasar moderasi dan dapat diperbarui sesuai perkembangan kebutuhan serta risiko platform.

### 2.5.3 Layanan yang Memerlukan Peninjauan

Beberapa jenis layanan tidak otomatis diperbolehkan atau dilarang. Admin harus menilai bentuk pekerjaan, tujuan, dan dampaknya.

| Jenis Jasa | Ketentuan |
|---|---|
| Bimbingan skripsi | Boleh untuk konsultasi dan pendampingan, bukan mengerjakan skripsi pelanggan |
| Proofreading | Boleh selama tidak menggantikan pekerjaan akademik pelanggan |
| Joki bangku | Hanya dapat dipertimbangkan jika reservasi tempat memang diizinkan dan tidak merugikan orang lain |
| Joki parkir | Boleh untuk bantuan parkir yang sah, bukan mengambil alih atau memperjualbelikan hak parkir secara ilegal |
| Jastip | Boleh untuk barang legal |
| Kurir makanan | Boleh selama pengiriman dan barang yang dibawa legal |
| Bantuan antrean | Boleh selama tidak melanggar aturan penyelenggara atau hak orang lain |
| Joki absensi | Dilarang karena melibatkan pemalsuan kehadiran |

Keputusan akhir terhadap layanan yang memerlukan peninjauan berada pada Admin berdasarkan kebijakan MINGLE.

## 2.6 Prinsip Hak Akses

Hak akses menggunakan role-based access control.

Semua pembatasan akses harus diperiksa di sisi server.

Menyembunyikan menu pada frontend tidak dianggap sebagai pengamanan.

Provider hanya dapat mengelola data yang menjadi miliknya.

Admin dapat mengelola data sesuai kewenangannya.

Superadmin/Dev memiliki hak akses tingkat sistem sesuai kebutuhan.

Customer tidak memiliki akses dashboard.

## 2.7 Asumsi dan Batasan

1. Sistem diakses melalui browser modern.
2. Customer tidak membutuhkan akun.
3. Provider memperoleh akun setelah proses onboarding dan validasi.
4. Mahasiswa menjadi fokus provider pada tahap awal.
5. Provider non-mahasiswa dapat ditambahkan tanpa perubahan besar pada struktur sistem.
6. MINGLE menerima jasa digital dan non-digital sesuai kebijakan platform.
7. Seluruh jasa yang diajukan harus melalui moderasi Admin.
8. Pembayaran MVP menggunakan mekanisme sederhana yang tetap menghasilkan data transaksi terstruktur.
9. Data pembayaran harus dapat digunakan untuk laporan dan analisis.
10. Sistem tidak menyimpan dana customer sebagai saldo internal kecuali dikembangkan pada fase berikutnya.
11. Sistem menggunakan Laravel dan MySQL.
12. Sistem dirancang modular agar fitur dapat dikembangkan berdasarkan SRS berikutnya.

---

# 3. KEBUTUHAN FUNGSIONAL

## 3.1 Customer

### FR-01 — Melihat Katalog Jasa

Customer dapat melihat daftar jasa yang berstatus aktif dan telah disetujui Admin.

Informasi minimal:

- Nama jasa.
- Provider.
- Kategori.
- Harga.
- Rating.
- Informasi singkat.

### FR-02 — Pencarian dan Filter

Customer dapat mencari jasa berdasarkan kata kunci.

Filter minimal:

- Kategori.
- Harga.
- Rating.

### FR-03 — Melihat Detail Jasa

Customer dapat melihat:

- Judul.
- Deskripsi.
- Harga.
- Estimasi pengerjaan.
- Profil provider.
- Portofolio.
- Rating.
- Review.

### FR-04 — Membuat Pesanan Tanpa Akun

Customer dapat membuat pesanan tanpa melakukan login.

Data minimal:

- Nama.
- Nomor kontak.
- Email.
- Detail pekerjaan.
- Deadline.
- Informasi lain yang dibutuhkan untuk pengerjaan.

Sistem melakukan validasi data di server.

### FR-05 — Pembuatan Kode Pesanan

Setiap pesanan menghasilkan kode unik dan sulit ditebak.

Contoh:

`MNG-7K2P9X`

Kode digunakan untuk pelacakan pesanan.

### FR-06 — Melakukan Pembayaran

Customer dapat melakukan pembayaran berdasarkan instruksi atau metode pembayaran yang disediakan MINGLE.

Sistem mencatat informasi pembayaran yang berkaitan dengan order.

### FR-07 — Tracking Pesanan

Customer dapat memasukkan kode pesanan untuk melihat:

- Status pesanan.
- Jasa.
- Provider.
- Waktu pemesanan.
- Informasi pembayaran yang relevan.
- Informasi progres yang diizinkan untuk ditampilkan.

### FR-08 — Review

Customer dapat memberikan rating dan review setelah pesanan berstatus selesai.

Satu order hanya dapat menghasilkan satu review.

### FR-37 — Pelaporan Layanan

Customer dapat melaporkan layanan apabila ditemukan indikasi:

- Penipuan.
- Pelanggaran kebijakan.
- Informasi jasa yang menyesatkan.
- Layanan yang membahayakan.
- Tindakan merugikan pihak lain.

Laporan dapat memuat alasan dan keterangan tambahan.

Sistem menyimpan laporan untuk ditinjau Admin.

## 3.2 Provider

### FR-09 — Aktivasi Akun Provider

Provider memperoleh akun setelah divalidasi oleh Admin.

Akun tidak dapat digunakan sebelum diaktifkan.

### FR-10 — Login dan Logout

Provider dapat login menggunakan kredensial yang diberikan atau ditetapkan setelah onboarding.

Sistem harus:

- Memvalidasi kredensial.
- Menggunakan session yang aman.
- Menolak akun nonaktif.
- Membatasi percobaan login berulang.

### FR-11 — Pemulihan Password

Provider dapat melakukan pemulihan password menggunakan mekanisme yang aman.

Password tidak disimpan dalam bentuk plaintext.

### FR-12 — Profil Provider

Provider dapat mengelola:

- Nama tampilan.
- Foto.
- Bio.
- Kategori keahlian.
- Informasi kontak yang diizinkan.
- Tipe provider.

Data sensitif seperti dokumen verifikasi tidak ditampilkan kepada publik.

### FR-13 — Portofolio

Provider dapat:

- Menambahkan portofolio.
- Mengedit portofolio.
- Menghapus atau mengarsipkan portofolio.
- Mengatur urutan portofolio.

File divalidasi oleh server.

### FR-14 — Mengelola Jasa

Provider dapat:

- Membuat jasa.
- Mengubah jasa.
- Menonaktifkan jasa.
- Mengarsipkan jasa.
- Melihat status moderasi.
- Memperbaiki jasa berdasarkan permintaan Admin.

Data jasa minimal:

- Judul.
- Kategori.
- Harga.
- Deskripsi.
- Estimasi pengerjaan.
- Portofolio jika relevan.

Provider dapat mengajukan jasa digital maupun non-digital.

Jasa baru harus melalui approval Admin sebelum tampil di katalog.

### FR-15 — Mengelola Pesanan

Provider dapat:

- Melihat pesanan masuk.
- Menerima pesanan.
- Menolak pesanan.
- Memperbarui status pesanan.
- Melihat detail pekerjaan.

### FR-16 — Melihat Pendapatan

Provider dapat melihat:

- Jumlah transaksi.
- Nilai transaksi.
- Komisi.
- Pendapatan bersih.
- Transaksi berdasarkan periode.
- Status pembayaran.

Pendapatan bersih mengikuti aturan komisi yang berlaku.

### FR-17 — Laporan Provider

Provider dapat melihat laporan berdasarkan periode.

Minimal:

- Jumlah order.
- Order selesai.
- Order ditolak.
- Nilai transaksi.
- Komisi.
- Pendapatan bersih.

## 3.3 Admin

### FR-18 — Login Admin

Admin dapat login menggunakan akun individual.

### FR-19 — Validasi Provider

Admin dapat:

- Melihat calon/provider yang harus divalidasi.
- Memeriksa data hasil onboarding.
- Memvalidasi status provider.
- Menerima provider.
- Menolak provider.
- Memberikan alasan penolakan.

### FR-20 — Aktivasi dan Penonaktifan Provider

Admin dapat:

- Mengaktifkan akun.
- Menonaktifkan akun.
- Melihat status akun.

Admin tidak boleh menonaktifkan satu-satunya akun Admin secara tidak sengaja.

### FR-21 — Approval dan Moderasi Jasa

Admin dapat:

- Melihat jasa baru.
- Meninjau informasi jasa.
- Menyetujui jasa.
- Menolak jasa.
- Meminta perbaikan jasa.
- Memberikan alasan penolakan atau perbaikan.
- Menonaktifkan jasa yang sudah terbit.
- Meninjau ulang jasa yang dilaporkan.

### FR-22 — Monitoring Order

Admin dapat:

- Melihat seluruh order.
- Mencari berdasarkan kode.
- Memfilter status.
- Melihat provider.
- Melihat status pembayaran.
- Melihat riwayat order.

### FR-23 — Pengelolaan Pembayaran

Admin dapat:

- Melihat pembayaran.
- Mencatat pembayaran.
- Mengubah status pembayaran sesuai kewenangan.
- Mencatat metode pembayaran.
- Mencatat referensi pembayaran.
- Melihat waktu pembayaran.

### FR-24 — Pengelolaan Komisi

Sistem menghitung:

**Komisi = Harga Jasa × 3%**

**Provider Net = Harga Jasa − Komisi**

Contoh:

- Harga jasa = Rp100.000.
- Komisi = Rp3.000.
- Provider Net = Rp97.000.

Nilai yang digunakan untuk perhitungan harus berasal dari harga yang tersimpan pada order.

### FR-25 — Komplain

Admin dapat:

- Melihat komplain.
- Mengubah status.
- Memberikan catatan penanganan.
- Menyimpan hasil penyelesaian.

### FR-26 — Kategori

Admin dapat:

- Membuat kategori.
- Mengubah kategori.
- Menonaktifkan kategori.

Kategori dapat dikembangkan tanpa mengubah struktur utama sistem.

### FR-27 — Konten Landing Page

Admin dapat mengelola:

- Judul.
- Deskripsi.
- Hero.
- Kategori unggulan.
- Jasa unggulan.
- Kontak.
- Sosial media.
- Footer.

### FR-28 — Laporan Admin

Admin dapat melihat laporan:

- Jumlah provider.
- Provider aktif.
- Jumlah jasa.
- Jasa aktif.
- Jumlah order.
- Order selesai.
- Order batal.
- Nilai transaksi.
- Total komisi.
- Pendapatan provider.
- Pembayaran.
- Laporan layanan.
- Transaksi berdasarkan periode.

Laporan dapat diekspor ke format yang dapat dibuka menggunakan spreadsheet.

### FR-36 — Moderasi dan Persetujuan Jasa

Setiap jasa yang diajukan harus melewati proses pemeriksaan Admin sebelum dipublikasikan.

Admin dapat:

- Menyetujui jasa.
- Menolak jasa.
- Meminta perbaikan layanan.
- Menonaktifkan jasa yang melanggar kebijakan.

Status moderasi harus tercatat di sistem.

### FR-38 — Penonaktifan Layanan

Admin dapat menonaktifkan jasa yang melanggar kebijakan MINGLE, termasuk jasa yang sebelumnya telah disetujui apabila ditemukan pelanggaran.

Alasan dan waktu penonaktifan perlu dicatat untuk kebutuhan audit.

## 3.4 Superadmin / Dev

### FR-29 — Pengelolaan Role

Superadmin/Dev dapat mengelola role dan hak akses sesuai struktur sistem.

### FR-30 — Konfigurasi Sistem

Superadmin/Dev dapat mengelola konfigurasi teknis yang memang diperlukan melalui sistem.

### FR-31 — Monitoring Sistem

Superadmin/Dev dapat melihat informasi teknis yang diperlukan untuk pemeliharaan sistem.

### FR-32 — Audit

Superadmin/Dev dapat melihat aktivitas sistem yang tercatat dalam audit log sesuai hak akses.

## 3.5 Audit Log

### FR-33 — Audit Aktivitas Penting

Sistem mencatat aktivitas penting seperti:

- Login.
- Logout.
- Aktivasi provider.
- Penolakan provider.
- Pengajuan jasa.
- Approval jasa.
- Penolakan jasa.
- Penonaktifan jasa.
- Penanganan laporan layanan.
- Perubahan status order.
- Pencatatan pembayaran.
- Perubahan komisi.
- Perubahan akun.
- Perubahan konfigurasi penting.

Audit log minimal memiliki:

- Actor.
- Action.
- Entity.
- Entity ID.
- Timestamp.
- Description.

Password, token, dan secret tidak boleh disimpan dalam audit log.

## 3.6 Kebutuhan Fungsional Tambahan — Cakupan Layanan

### FR-34 — Kategori Jasa Fleksibel

Sistem menyediakan kategori jasa yang dapat dikelola oleh Admin.

Admin dapat menambahkan, mengubah, dan menonaktifkan kategori sesuai kebutuhan.

### FR-35 — Pengajuan Jasa Berbagai Jenis

Provider dapat mengajukan jasa digital maupun non-digital selama memenuhi kebijakan layanan MINGLE.

Sistem tidak membatasi pengajuan jasa hanya pada bidang teknologi atau keahlian digital.

### FR-36 — Moderasi dan Persetujuan Jasa

Setiap jasa yang diajukan harus melewati proses pemeriksaan Admin sebelum dipublikasikan.

Admin dapat menyetujui, menolak, atau meminta perbaikan layanan.

### FR-37 — Pelaporan Layanan

Sistem menyediakan fasilitas pelaporan layanan oleh pengguna apabila ditemukan indikasi penipuan, pelanggaran kebijakan, atau tindakan merugikan.

Laporan dapat ditinjau dan ditindaklanjuti oleh Admin.

### FR-38 — Penonaktifan Layanan

Admin dapat menonaktifkan jasa yang melanggar kebijakan MINGLE, termasuk jasa yang sebelumnya telah disetujui apabila ditemukan pelanggaran.

---

# 4. KEBUTUHAN NONFUNGSIONAL

## 4.1 Keamanan

### NFR-01
Password disimpan menggunakan hashing yang aman.

### NFR-02
Data sensitif customer dilindungi dari akses tidak sah.

### NFR-03
Sistem produksi menggunakan HTTPS.

### NFR-04
Debug mode dinonaktifkan pada production.

### NFR-05
Input divalidasi di sisi server.

### NFR-06
Sistem memiliki perlindungan terhadap:

- SQL Injection.
- XSS.
- CSRF.
- Malicious upload.
- Unauthorized access.
- Privilege escalation.

### NFR-07
Kredensial seperti database password, APP_KEY, API key, dan secret tidak disimpan di repository.

### NFR-08
Akun Provider, Admin, dan Superadmin/Dev bersifat individual.

### NFR-09
Kode pesanan dibuat secara acak dan sulit ditebak.

### NFR-10
Tracking order memiliki rate limiting untuk mencegah brute-force kode pesanan.

### NFR-11
Akses terhadap laporan layanan dan data pelapor dibatasi sesuai kewenangan.

## 4.2 Kinerja

### NFR-12
Halaman utama, katalog, dan detail jasa ditargetkan dapat dimuat maksimal 3 detik pada kondisi pengujian yang ditentukan.

### NFR-13
Sistem MVP ditargetkan mampu menangani minimal 100 pengguna konkuren sebagai target awal.

### NFR-14
Gambar dan file harus dioptimalkan.

### NFR-15
Daftar data panjang menggunakan pagination.

### NFR-16
Query database harus menggunakan indexing dan relasi yang sesuai kebutuhan.

## 4.3 Usability

### NFR-17
Customer dapat menyelesaikan proses pemesanan tanpa login.

### NFR-18
Provider dapat memahami dashboard tanpa bantuan teknis berlebihan.

### NFR-19
UI responsif pada laptop dan smartphone.

### NFR-20
Sistem menyediakan:

- Loading state.
- Empty state.
- Success state.
- Error state.
- Confirmation state.

## 4.4 Kompatibilitas

Sistem ditargetkan mendukung:

- Google Chrome.
- Microsoft Edge.
- Safari.
- Android browser.

Pengujian dilakukan pada perangkat laptop dan smartphone.

## 4.5 Maintainability

### NFR-21
Kode mengikuti struktur dan konvensi Laravel.

### NFR-22
Source code dikelola menggunakan Git.

### NFR-23
Database menggunakan migration yang terdokumentasi.

### NFR-24
Perubahan struktur database tidak dilakukan secara manual tanpa migration atau mekanisme yang terdokumentasi.

### NFR-25
Konfigurasi environment dipisahkan dari source code.

### NFR-26
Sistem memiliki dokumentasi instalasi dan deployment.

## 4.6 Backup

Sistem menyediakan:

- Backup database berkala.
- Prosedur restore.
- Dokumentasi backup.
- Pengujian restore.

Frekuensi backup dapat disesuaikan dengan infrastruktur MVP.

---

# 5. ATURAN BISNIS

### BR-01 — Customer Tanpa Akun
Customer tidak diwajibkan membuat akun untuk melakukan pemesanan.

### BR-02 — Provider Melalui Onboarding
Provider memperoleh akun melalui proses onboarding yang dimulai dari Google Form dan divalidasi Admin.

### BR-03 — Fokus Provider
MINGLE memprioritaskan mahasiswa sebagai provider pada tahap awal, tetapi sistem tetap mendukung provider non-mahasiswa.

### BR-04 — Provider Terverifikasi
Hanya provider yang telah disetujui dan diaktifkan Admin yang dapat menawarkan jasa.

### BR-05 — Approval Jasa
Jasa harus disetujui Admin sebelum tampil di katalog.

### BR-06 — Harga Order
Harga jasa disalin ke data order ketika customer melakukan pemesanan. Perubahan harga jasa setelah order dibuat tidak mengubah harga order lama.

### BR-07 — Order Code
Setiap order wajib memiliki kode unik.

### BR-08 — Status Order
Status minimal:

- Menunggu.
- Diterima.
- Dikerjakan.
- Selesai.
- Ditolak.
- Dibatalkan.

### BR-09 — Review
Review hanya dapat dibuat setelah order selesai. Satu order hanya dapat memiliki satu review.

### BR-10 — Komisi
Komisi dasar MINGLE sebesar 3% dari harga jasa. Provider memperoleh 97% dari harga jasa.

### BR-11 — Payment
MVP menggunakan mekanisme pembayaran sederhana yang dapat dicatat sistem. Sistem harus dapat menghubungkan pembayaran dengan order.

### BR-12 — Laporan
Data order dan payment harus dapat digunakan untuk menghasilkan laporan dan analisis bagi Admin. Data pendapatan yang relevan juga harus tersedia bagi Provider.

### BR-13 — Data Customer
Data customer hanya dapat diakses oleh pihak yang memiliki kewenangan terhadap order tersebut.

### BR-14 — Data Provider
Data sensitif provider tidak boleh ditampilkan kepada publik.

### BR-15 — Penghapusan Data
Data yang sudah memiliki relasi transaksi tidak boleh dihapus sembarangan. Gunakan inactive, archived, atau soft delete sesuai kebutuhan data.

### BR-16 — Fleksibilitas Layanan
MINGLE menerima jasa digital dan non-digital selama sesuai kebijakan platform.

### BR-17 — Moderasi Layanan
Seluruh jasa yang diajukan provider harus melalui persetujuan Admin sebelum dipublikasikan.

### BR-18 — Larangan Layanan
Layanan yang melanggar hukum, mengandung penipuan, pemalsuan, atau merugikan pihak lain tidak diperbolehkan.

### BR-19 — Evaluasi Layanan
Admin dapat meninjau ulang layanan yang telah dipublikasikan apabila terdapat laporan atau indikasi pelanggaran.

### BR-20 — Pengembangan Kategori
Kategori jasa dapat dikembangkan tanpa mengubah struktur utama sistem, selama masih mengikuti aturan bisnis MINGLE.

---

# 6. RANCANGAN ENTITAS DATA

Rancangan berikut menjadi dasar konseptual ERD dan database. Atribut dapat disesuaikan saat penyusunan ERD dan database fisik.

## 6.1 Users

Akun yang memiliki akses dashboard.

Atribut konseptual:

- id
- name
- email
- password
- role
- is_active
- last_login_at
- timestamps

Role minimal:

- provider
- admin
- superadmin/dev

Customer tidak memiliki record akun.

## 6.2 Provider Profiles

Profil provider.

Atribut konseptual:

- id
- user_id
- provider_type
- university
- nim
- verification_status
- verified_at
- rejection_reason
- display_name
- bio
- photo
- contact
- timestamps

`provider_type` minimal:

- student
- non_student

Data mahasiswa dapat memiliki university/NIM. Provider non-mahasiswa tidak dipaksa memiliki atribut akademik yang tidak relevan.

## 6.3 Categories

Kategori jasa.

Atribut:

- id
- name
- slug
- description
- is_active
- timestamps

Kategori dikelola secara dinamis oleh Admin.

## 6.4 Services

Jasa yang ditawarkan provider.

Atribut:

- id
- provider_id
- category_id
- title
- slug
- description
- price
- estimated_days
- status
- rejection_reason
- moderated_by
- moderated_at
- timestamps

Status minimal:

- pending
- published
- rejected
- revision
- inactive
- archived

Keterangan:

- `pending`: menunggu pemeriksaan Admin.
- `published`: telah disetujui dan dapat ditampilkan.
- `rejected`: ditolak Admin.
- `revision`: perlu diperbaiki provider.
- `inactive`: dinonaktifkan.
- `archived`: diarsipkan.

Struktur service dibuat fleksibel agar dapat menampung jasa digital maupun non-digital. Penambahan kategori baru tidak memerlukan tabel layanan terpisah.

## 6.5 Portfolio Items

Contoh pekerjaan provider.

Atribut:

- id
- provider_id
- service_id
- media_id
- caption
- display_order
- timestamps

## 6.6 Orders

Pesanan customer.

Atribut konseptual:

- id
- order_code
- service_id
- provider_id
- customer_name
- customer_contact
- customer_email
- job_details
- deadline
- price
- status
- timestamps

Customer tidak memiliki `user_id`.

Harga disimpan sebagai snapshot ketika order dibuat.

## 6.7 Order Status Logs

Riwayat perubahan status pesanan.

Atribut:

- id
- order_id
- status
- changed_by
- note
- created_at

## 6.8 Payments

Data pembayaran.

Atribut:

- id
- order_id
- amount
- method
- status
- reference
- paid_at
- recorded_by
- note
- timestamps

Status minimal:

- pending
- paid
- failed
- expired
- cancelled

## 6.9 Commissions

Data komisi platform.

Atribut:

- id
- order_id
- commission_rate
- commission_amount
- provider_net_amount
- status
- recorded_at
- timestamps

## 6.10 Reviews

Review customer.

Atribut:

- id
- order_id
- service_id
- rating
- comment
- timestamps

`order_id` bersifat unik agar satu order hanya dapat memiliki satu review.

## 6.11 Complaints

Komplain customer/provider terkait transaksi.

Atribut:

- id
- order_id
- description
- status
- handled_by
- resolution_note
- timestamps

## 6.12 Service Reports

Data laporan terhadap layanan yang tersedia di MINGLE.

Atribut konseptual:

- id
- service_id
- reporter_name atau reporter_identifier sesuai mekanisme pelaporan
- reason
- description
- status
- handled_by
- admin_note
- resolution_note
- timestamps

Status minimal:

- pending
- reviewing
- resolved
- rejected

Catatan: Identitas pelapor perlu dikelola sesuai kebutuhan validasi laporan dan kebijakan privasi. Sistem tidak boleh menampilkan identitas pelapor kepada publik.

## 6.13 Media

Pengelolaan file.

Atribut:

- id
- uploaded_by
- original_name
- path
- mime_type
- size
- alt_text
- timestamps

## 6.14 Site Settings

Konfigurasi konten platform.

Atribut:

- key
- value

Digunakan untuk:

- Landing page.
- Kontak.
- Sosial media.
- Footer.
- Konfigurasi non-secret.

Secret infrastructure tidak disimpan di tabel ini.

## 6.15 Audit Logs

Catatan aktivitas sistem.

Atribut:

- id
- user_id
- action
- entity_type
- entity_id
- description
- created_at

## 6.16 Password Reset Tokens

Digunakan untuk mekanisme reset password.

Atribut mengikuti implementasi Laravel.

---

# 7. RELASI DATA UTAMA

1. Satu `user` dapat memiliki satu `provider_profile` jika role-nya provider.
2. Satu provider dapat memiliki banyak service.
3. Satu provider dapat memiliki banyak portfolio item.
4. Satu category memiliki banyak service.
5. Satu service dapat memiliki banyak order.
6. Satu service dapat memiliki banyak service report.
7. Satu order hanya mengacu pada satu service.
8. Satu order mengacu pada satu provider.
9. Satu order memiliki banyak status log.
10. Satu order memiliki maksimal satu review.
11. Satu order dapat memiliki data payment.
12. Satu order memiliki data commission.
13. Satu order dapat memiliki complaint.
14. Satu user dapat menghasilkan banyak audit log.
15. Harga pada order disimpan sebagai snapshot harga saat transaksi dibuat.
16. Laporan layanan terhubung dengan service yang dilaporkan.
17. Admin yang menangani laporan layanan dicatat pada data laporan.

---

# 8. API DAN BACKEND

## 8.1 Prinsip API

API/endpoint harus mengikuti:

**Fitur + Resource + Role + Authorization.**

API tidak boleh hanya dibuat berdasarkan struktur halaman.

Setiap endpoint harus memiliki:

- Authentication.
- Authorization.
- Validation.
- Response handling.
- Error handling.
- Logging sesuai kebutuhan.

## 8.2 Public API / Endpoint

Contoh resource:

```text
GET    /api/services
GET    /api/services/{id}
GET    /api/categories
GET    /api/providers/{id}

POST   /api/orders
POST   /api/orders/{code}/payment
GET    /api/orders/{code}
POST   /api/orders/{code}/review

POST   /api/services/{id}/reports
```

Endpoint public tidak boleh memberikan data sensitif.

Endpoint pelaporan harus memiliki validasi dan perlindungan penyalahgunaan.

## 8.3 Provider API / Endpoint

Contoh:

```text
GET    /api/provider/profile
PUT    /api/provider/profile

GET    /api/provider/services
POST   /api/provider/services
PUT    /api/provider/services/{id}
PATCH  /api/provider/services/{id}/status

GET    /api/provider/orders
GET    /api/provider/orders/{id}
PATCH  /api/provider/orders/{id}/status

GET    /api/provider/reports
GET    /api/provider/earnings
```

Semua endpoint Provider wajib melakukan authorization terhadap provider yang sedang login.

Pengajuan jasa baru harus menghasilkan status moderasi `pending` dan tidak langsung dipublikasikan.

## 8.4 Admin API / Endpoint

Contoh:

```text
GET    /api/admin/providers
PATCH  /api/admin/providers/{id}/verify
PATCH  /api/admin/providers/{id}/status

GET    /api/admin/services
PATCH  /api/admin/services/{id}/approve
PATCH  /api/admin/services/{id}/reject
PATCH  /api/admin/services/{id}/request-revision
PATCH  /api/admin/services/{id}/deactivate

GET    /api/admin/service-reports
GET    /api/admin/service-reports/{id}
PATCH  /api/admin/service-reports/{id}

GET    /api/admin/orders
GET    /api/admin/payments
POST   /api/admin/payments
GET    /api/admin/commissions

GET    /api/admin/complaints
PATCH  /api/admin/complaints/{id}

GET    /api/admin/reports
GET    /api/admin/audit-logs
```

## 8.5 Superadmin/Dev API

Endpoint Superadmin/Dev dibuat berdasarkan kebutuhan sistem.

Contoh:

```text
GET    /api/system/users
PATCH  /api/system/users/{id}/role
GET    /api/system/audit-logs
GET    /api/system/health
```

Endpoint tersebut harus dilindungi authorization tingkat tinggi.

## 8.6 Backend Architecture

Backend minimal mengikuti pemisahan:

```text
Route
  ↓
Middleware
  ↓
Authorization
  ↓
Controller
  ↓
Request Validation
  ↓
Service / Business Logic
  ↓
Model / Database
  ↓
Response
```

Business rule penting tidak boleh hanya berada di JavaScript frontend.

---

# 9. PEMODELAN SISTEM

## 9.1 Use Case Diagram

Use Case harus menggunakan empat aktor.

### Customer

- Melihat katalog.
- Mencari jasa.
- Filter jasa.
- Melihat detail jasa.
- Membuat pesanan.
- Melakukan pembayaran.
- Melacak pesanan.
- Memberikan review.
- Melaporkan layanan.

### Provider

- Login.
- Kelola profil.
- Kelola portofolio.
- Mengajukan jasa.
- Mengubah jasa.
- Melihat status moderasi.
- Memperbaiki jasa.
- Kelola pesanan.
- Update status pesanan.
- Melihat pendapatan.
- Melihat laporan.

### Admin

- Login.
- Validasi provider.
- Aktivasi provider.
- Approval jasa.
- Menolak jasa.
- Meminta perbaikan jasa.
- Menonaktifkan jasa.
- Kelola kategori.
- Meninjau laporan layanan.
- Menangani laporan layanan.
- Monitoring order.
- Kelola pembayaran.
- Kelola komisi.
- Kelola komplain.
- Kelola landing page.
- Melihat laporan.
- Kelola akun.
- Melihat audit log.

### Superadmin/Dev

- Login.
- Kelola role.
- Kelola akses.
- Monitoring sistem.
- Konfigurasi sistem.
- Audit sistem.

## 9.2 Activity Diagram

Activity Diagram diturunkan dari Use Case.

Activity utama yang wajib dimodelkan:

1. Provider onboarding.
2. Login Provider.
3. Provider mengajukan jasa.
4. Admin melakukan moderasi jasa.
5. Provider memperbaiki jasa.
6. Customer melakukan order.
7. Payment.
8. Provider memproses order.
9. Customer tracking order.
10. Penyelesaian order.
11. Review.
12. Customer melaporkan layanan.
13. Admin menangani laporan layanan.
14. Admin menangani komplain.
15. Admin membuat laporan.

## 9.3 Activity — Provider Onboarding

```text
Provider
   ↓
Mengakses Instagram/TikTok MINGLE
   ↓
Mengisi Google Form
   ↓
Data diterima Admin
   ↓
Admin melakukan validasi
   ↓
[Valid?]
 ├── Tidak → Ditolak / diberi informasi
 │
 └── Ya
      ↓
Admin membuat/mengaktifkan akun
      ↓
Provider menerima akses
      ↓
Provider Login
      ↓
Melengkapi Profil
      ↓
Provider dapat mengajukan Jasa
```

## 9.4 Activity — Pengajuan dan Moderasi Jasa

```text
Provider
   ↓
Login
   ↓
Mengisi Form Pengajuan Jasa
   ↓
Mengirim Pengajuan
   ↓
Sistem menyimpan jasa dengan status Pending
   ↓
Admin meninjau jasa
   ↓
[Hasil Moderasi]
 ├── Disetujui
 │      ↓
 │   Status Published
 │      ↓
 │   Jasa tampil di katalog
 │
 ├── Perlu Perbaikan
 │      ↓
 │   Status Revision
 │      ↓
 │   Provider memperbaiki jasa
 │      ↓
 │   Mengajukan kembali
 │
 └── Ditolak
        ↓
     Status Rejected
        ↓
     Provider menerima alasan penolakan
```

## 9.5 Activity — Customer Order

```text
Customer
   ↓
Pilih Jasa
   ↓
Lihat Detail
   ↓
Isi Form Order
   ↓
Validasi
   ↓
[Valid?]
 ├── Tidak → Perbaiki Form
 │
 └── Ya
      ↓
Generate Order Code
      ↓
Simpan Order
      ↓
Payment sesuai mekanisme MVP
      ↓
Simpan Payment
      ↓
Order Menunggu / Diproses
      ↓
Provider Memproses
      ↓
Selesai
      ↓
Customer Review
```

## 9.6 Activity — Payment

```text
Customer
   ↓
Melakukan pembayaran
   ↓
Sistem / Admin mencatat transaksi
   ↓
Validasi pembayaran
   ↓
[Valid?]
 ├── Tidak → Status gagal/pending
 │
 └── Ya
      ↓
Payment = Paid
      ↓
Order dapat diproses sesuai aturan operasional
      ↓
Data masuk laporan
      ↓
Komisi dihitung
```

Mekanisme pembayaran dapat dikembangkan tanpa mengubah struktur bisnis utama selama data pembayaran tetap terhubung dengan order.

## 9.7 Activity — Pelaporan Layanan

```text
Customer
   ↓
Melihat layanan
   ↓
Memilih Laporkan Layanan
   ↓
Mengisi alasan dan keterangan
   ↓
Mengirim laporan
   ↓
Sistem menyimpan laporan
   ↓
Admin menerima laporan
   ↓
Admin meninjau laporan
   ↓
[Terbukti melanggar?]
 ├── Tidak
 │      ↓
 │   Laporan ditolak / diselesaikan
 │
 └── Ya
        ↓
     Admin menentukan tindakan
        ↓
     Peringatan / meminta perbaikan /
     menonaktifkan layanan
        ↓
     Hasil penanganan dicatat
```

---

# 10. BUSINESS FLOW

## 10.1 Customer Flow

```text
Landing
 ↓
Katalog
 ↓
Cari / Filter
 ↓
Detail Jasa
 ↓
Pesan
 ↓
Isi Form
 ↓
Konfirmasi
 ↓
Payment
 ↓
Order Code
 ↓
Tracking
 ↓
Order selesai
 ↓
Review
```

Pelaporan layanan dapat dilakukan dari halaman detail jasa.

## 10.2 Provider Flow

```text
Instagram/TikTok
 ↓
Google Form
 ↓
Validasi Admin
 ↓
Akun Aktif
 ↓
Login
 ↓
Profil
 ↓
Pengajuan Jasa
 ↓
Moderasi Admin
 ↓
Jasa Disetujui
 ↓
Jasa Terbit
 ↓
Order Masuk
 ↓
Terima
 ↓
Kerjakan
 ↓
Selesai
 ↓
Pendapatan
 ↓
Laporan
```

Jika jasa perlu diperbaiki, provider melakukan perubahan dan mengajukan ulang untuk diperiksa Admin.

## 10.3 Admin Flow

```text
Login
 ↓
Dashboard
 ↓
Validasi Provider
 ↓
Moderasi Jasa
 ↓
Pengelolaan Kategori
 ↓
Penanganan Laporan Layanan
 ↓
Monitoring Order
 ↓
Monitoring Payment
 ↓
Komisi
 ↓
Komplain
 ↓
Laporan
 ↓
Audit
```

---

# 11. KEBUTUHAN DATABASE

Database harus mengikuti ERD dan business rules.

Prinsip:

1. Foreign key digunakan untuk menjaga integritas relasi.
2. Index digunakan pada data yang sering dicari.
3. Order code harus unique.
4. Email akun harus unique.
5. Provider hanya dapat memiliki satu akun aktif yang sesuai identitas sistem.
6. Harga order disimpan sebagai snapshot.
7. Data payment terhubung dengan order.
8. Data commission terhubung dengan order.
9. Data status order memiliki riwayat.
10. Data transaksi tidak boleh hilang karena penghapusan provider/service secara sembarangan.
11. Kategori dikelola secara dinamis.
12. Status moderasi jasa disimpan dalam database.
13. Data laporan layanan terhubung dengan jasa yang dilaporkan.
14. Data penanganan laporan dapat ditelusuri melalui Admin dan audit log.

Migration database menjadi sumber utama struktur database pada implementasi Laravel.

---

# 12. DASHBOARD

## 12.1 Provider Dashboard

Menu:

- Dashboard.
- Profil.
- Portofolio.
- Jasa Saya.
- Pesanan.
- Pembayaran.
- Pendapatan.
- Laporan.

Dashboard menampilkan:

- Jumlah order.
- Order aktif.
- Order selesai.
- Pendapatan.
- Rating.
- Jasa aktif.
- Status moderasi jasa.

## 12.2 Admin Dashboard

Menu:

- Dashboard.
- Provider.
- Verifikasi Provider.
- Jasa.
- Moderasi Jasa.
- Kategori.
- Laporan Layanan.
- Pesanan.
- Pembayaran.
- Komisi.
- Komplain.
- Laporan.
- Landing Page.
- Akun.
- Audit Log.

Dashboard menampilkan:

- Provider aktif.
- Jasa aktif.
- Jasa menunggu moderasi.
- Laporan layanan masuk.
- Order.
- Transaksi.
- Pembayaran.
- Komisi.
- Order selesai.
- Komplain.
- Statistik periode.

## 12.3 Superadmin/Dev Dashboard

Menu mengikuti kebutuhan sistem.

Minimal:

- System Overview.
- Users & Roles.
- Permissions.
- Audit.
- Configuration.
- System Monitoring.

---

# 13. PAYMENT DAN LAPORAN

## 13.1 Prinsip Payment MVP

Payment tidak harus menggunakan sistem payment gateway kompleks pada tahap awal.

Yang wajib adalah:

- Setiap pembayaran terhubung ke order.
- Nominal tercatat.
- Metode tercatat.
- Status tercatat.
- Waktu tercatat.
- Referensi dapat disimpan.
- Admin dapat melakukan verifikasi.
- Data dapat masuk laporan.

Mekanisme pembayaran final dan urutan pembayaran terhadap penerimaan order perlu ditetapkan sebelum implementasi detail.

## 13.2 Laporan Provider

Provider dapat melihat:

| Data | Keterangan |
|---|---|
| Total Order | Jumlah pesanan |
| Order Selesai | Pesanan selesai |
| Gross Transaction | Nilai transaksi |
| Commission | Komisi MINGLE |
| Net Income | Pendapatan provider |
| Paid Order | Pesanan yang pembayarannya tercatat |
| Period | Periode laporan |

## 13.3 Laporan Admin

Admin dapat melihat:

- Total provider.
- Provider aktif.
- Total jasa.
- Jasa aktif.
- Jasa menunggu moderasi.
- Jumlah laporan layanan.
- Total order.
- Order selesai.
- Total transaksi.
- Total payment.
- Total komisi.
- Pendapatan provider.
- Transaksi per kategori.
- Transaksi per periode.

Data laporan dapat digunakan untuk evaluasi dan pengembangan bisnis MINGLE.

---

# 14. SECURITY

Keamanan menjadi bagian dari setiap fitur, bukan fitur tambahan.

## 14.1 Authentication

Provider, Admin, dan Superadmin wajib login.

## 14.2 Authorization

Setiap request dashboard harus diperiksa berdasarkan role.

## 14.3 Validation

Semua input dari user harus divalidasi server.

## 14.4 File Upload

File harus diperiksa:

- MIME type.
- Extension.
- Ukuran.
- Lokasi penyimpanan.
- Nama file.
- Akses publik/private.

## 14.5 Order Code

Order code harus:

- Random.
- Sulit ditebak.
- Tidak menggunakan ID database langsung.
- Memiliki rate limit.

## 14.6 Data Privacy

Data sensitif tidak boleh tampil di halaman publik.

Data customer dan pelapor hanya dapat diakses sesuai kebutuhan dan kewenangan.

## 14.7 Moderasi Layanan

Jasa yang belum disetujui tidak boleh tampil di katalog publik.

Jasa yang dinonaktifkan Admin tidak boleh tetap dapat dipesan melalui akses langsung.

## 14.8 Pelaporan Layanan

Fasilitas laporan harus memiliki validasi dan perlindungan terhadap spam atau penyalahgunaan.

Data pelapor tidak boleh ditampilkan kepada provider atau publik tanpa dasar kewenangan yang jelas.

## 14.9 Audit

Aktivitas penting, termasuk perubahan status moderasi dan penanganan laporan, dicatat dalam audit log.

---

# 15. TRACEABILITY

Setiap requirement harus dapat dilacak ke implementasi.

Contoh:

```text
FR-05
 ↓
Use Case: Membuat Order
 ↓
Activity Diagram: Customer Order
 ↓
ERD: orders
 ↓
Database: orders table
 ↓
Backend: OrderController / Order Service
 ↓
Route: /orders
 ↓
UI: Order Form
 ↓
Test Case: Customer dapat membuat pesanan
```

Contoh moderasi jasa:

```text
FR-36
 ↓
Use Case: Moderasi Jasa
 ↓
Activity Diagram: Pengajuan dan Moderasi Jasa
 ↓
ERD: services + users
 ↓
Database: services table
 ↓
Backend: Admin Service Controller
 ↓
API: /api/admin/services/{id}/approve
 ↓
UI: Admin Moderation
 ↓
Test Case: Jasa tidak tampil sebelum disetujui
```

Contoh pelaporan layanan:

```text
FR-37
 ↓
Use Case: Melaporkan Layanan
 ↓
Activity Diagram: Pelaporan Layanan
 ↓
ERD: service_reports + services
 ↓
Database: service_reports
 ↓
Backend: ServiceReport Controller
 ↓
API: /api/services/{id}/reports
 ↓
UI: Report Service
 ↓
Test Case: Laporan berhasil dikirim dan ditinjau Admin
```

Dengan demikian, perubahan pada satu requirement dapat diketahui dampaknya terhadap sistem.

---

# 16. KRITERIA PENERIMAAN

Sistem dianggap memenuhi kebutuhan dasar apabila:

1. Customer dapat menggunakan marketplace tanpa membuat akun.
2. Customer dapat melihat katalog jasa.
3. Customer dapat mencari dan memfilter jasa.
4. Customer dapat melihat detail jasa dan provider.
5. Customer dapat membuat order tanpa login.
6. Setiap order menghasilkan order code unik.
7. Customer dapat melacak order menggunakan kode.
8. Provider hanya dapat masuk setelah akun diaktifkan.
9. Provider mahasiswa dapat menggunakan sistem.
10. Struktur provider dapat mendukung non-mahasiswa.
11. Provider dapat mengajukan jasa digital maupun non-digital.
12. Kategori jasa dapat dikelola Admin.
13. Jasa tidak tampil sebelum approval Admin.
14. Admin dapat menolak atau meminta perbaikan jasa.
15. Provider dapat melihat status moderasi jasa.
16. Admin dapat menonaktifkan jasa yang melanggar kebijakan.
17. Customer dapat melaporkan layanan.
18. Admin dapat meninjau dan menangani laporan layanan.
19. Provider dapat menerima dan mengelola order.
20. Payment tercatat dan terhubung dengan order.
21. Sistem menghitung komisi 3%.
22. Provider dapat melihat pendapatan.
23. Admin dapat melihat laporan transaksi.
24. Admin dapat melihat laporan komisi.
25. Admin dapat melakukan validasi provider.
26. Admin dapat menangani komplain.
27. Superadmin/Dev dapat menjalankan fungsi sistem sesuai hak akses.
28. Unauthorized user tidak dapat mengakses endpoint role lain.
29. File upload tidak menerima file berbahaya.
30. Password tidak tersimpan plaintext.
31. Order code memiliki rate limit.
32. Audit log mencatat aktivitas penting.
33. Database menjaga integritas relasi.
34. Website responsif pada laptop dan smartphone.
35. Backup dan restore dapat dilakukan.
36. Dokumentasi deployment tersedia.

---

# 17. TESTING

Testing dibagi menjadi:

## 17.1 Functional Testing

Memastikan setiap fitur berjalan sesuai requirement.

## 17.2 Authorization Testing

Menguji:

- Customer → Provider dashboard.
- Provider → Provider lain.
- Provider → Admin.
- Admin → Superadmin.
- Unauthenticated → Protected endpoint.

Akses yang tidak sesuai harus ditolak.

## 17.3 Security Testing

Menguji:

- CSRF.
- XSS.
- SQL Injection.
- Brute force.
- Malicious upload.
- Privilege escalation.
- Unauthorized access.
- Penyalahgunaan fasilitas pelaporan.

## 17.4 Service Moderation Testing

Menguji:

- Jasa baru berstatus pending.
- Jasa pending tidak tampil di katalog.
- Admin dapat menyetujui jasa.
- Admin dapat menolak jasa.
- Admin dapat meminta perbaikan.
- Provider dapat memperbaiki dan mengajukan ulang.
- Jasa yang dinonaktifkan tidak dapat dipesan.

## 17.5 Service Report Testing

Menguji:

- Customer dapat mengirim laporan.
- Data laporan tersimpan.
- Admin dapat melihat laporan.
- Admin dapat mengubah status penanganan.
- Admin dapat menonaktifkan jasa berdasarkan hasil peninjauan.
- Data pelapor tidak tampil kepada pihak yang tidak berwenang.

## 17.6 Payment Testing

Menguji:

- Payment pending.
- Payment paid.
- Payment failed.
- Nominal tidak sesuai.
- Order tidak ditemukan.
- Duplikasi payment.
- Komisi.
- Provider net income.

## 17.7 Integration Testing

Menguji hubungan:

```text
Order → Payment → Commission → Provider Report → Admin Report
```

Serta:

```text
Service → Moderation → Publication → Service Report → Admin Review
```

## 17.8 User Acceptance Testing

Customer, Provider, dan Admin menguji alur utama menggunakan skenario nyata atau dummy.

---

# 18. TAHAPAN PENGEMBANGAN

## Tahap 1 — Finalisasi Requirement

- Finalisasi SRS.
- Finalisasi business rules.
- Finalisasi role.
- Finalisasi kebijakan layanan.
- Finalisasi business flow.

## Tahap 2 — System Design

- Use Case Diagram.
- Activity Diagram.
- ERD.
- DFD.
- Database schema.
- API mapping.
- Authorization matrix.

## Tahap 3 — UI/UX

- Wireframe.
- Prototype.
- Design system.
- Responsive layout.

## Tahap 4 — Backend

- Laravel setup.
- Authentication.
- Role.
- Provider.
- Category.
- Service.
- Service moderation.
- Service report.
- Order.
- Payment.
- Commission.
- Report.
- Audit log.

## Tahap 5 — Frontend

- Landing page.
- Katalog.
- Detail jasa.
- Order.
- Tracking.
- Pelaporan layanan.
- Provider dashboard.
- Admin dashboard.
- Moderasi jasa.
- Penanganan laporan.

## Tahap 6 — Integration

Menghubungkan:

```text
Frontend
 ↓
Backend
 ↓
Database
 ↓
Payment
 ↓
Moderation
 ↓
Report
```

## Tahap 7 — Testing

- Functional.
- Authorization.
- Security.
- Performance.
- Usability.
- Integration.
- Moderation.
- Service report.

## Tahap 8 — Pilot

Target awal dapat menggunakan:

- Provider mahasiswa.
- Transaksi terbatas.
- Lingkungan Bandung.
- Kategori jasa terpilih.
- Data dummy sebelum produksi.

Hasil pilot digunakan untuk menentukan pengembangan berikutnya.

---

# 19. FUTURE DEVELOPMENT

Fitur berikut dapat dikembangkan setelah MVP tervalidasi:

1. Provider non-mahasiswa secara lebih luas.
2. Payment gateway otomatis.
3. Escrow.
4. Refund.
5. Customer account opsional.
6. Internal chat.
7. Notifikasi WhatsApp.
8. Mobile application.
9. Integrasi kampus.
10. Sistem voucher/promo.
11. Recommendation system.
12. Analytics yang lebih mendalam.
13. Verifikasi otomatis.
14. Sistem pencairan dana provider.
15. Pengembangan wilayah di luar Bandung.

Future development harus melalui evaluasi kebutuhan dan revisi SRS sebelum implementasi.

---

# 20. KEBERLANJUTAN DAN SERAH TERIMA

1. Repository berada di bawah kendali tim.
2. Source code menggunakan Git.
3. Database menggunakan migration.
4. Dokumentasi deployment tersedia.
5. Dokumentasi environment tersedia.
6. Dokumentasi role tersedia.
7. Dokumentasi API tersedia.
8. Dokumentasi database tersedia.
9. Backup dan restore terdokumentasi.
10. Tidak ada credential yang ditulis dalam dokumen publik.
11. Struktur kode harus dapat dilanjutkan anggota lain.
12. Perubahan requirement harus dicatat.

---

# 21. KEBIJAKAN DATA DAN PRIVASI

1. Sistem hanya mengumpulkan data yang diperlukan.
2. Data customer hanya digunakan untuk kebutuhan transaksi.
3. Data provider digunakan untuk kebutuhan onboarding, verifikasi, operasional, dan publikasi profil yang diizinkan.
4. Data sensitif tidak ditampilkan ke publik.
5. Dokumen verifikasi provider hanya dapat diakses pihak yang berwenang.
6. Data pembayaran digunakan untuk kebutuhan transaksi dan laporan.
7. Data pelaporan layanan dikelola sesuai kebutuhan penanganan laporan.
8. Identitas pelapor tidak ditampilkan kepada publik.
9. Retensi data harus ditentukan sebelum produksi.
10. Kebijakan privasi disiapkan sebelum peluncuran.
11. Pengelolaan data harus memperhatikan prinsip perlindungan data pribadi yang berlaku.

---

# 22. RISIKO DAN MITIGASI

| Risiko | Mitigasi |
|---|---|
| Provider tidak berkualitas | Validasi, approval jasa, rating, review |
| Provider palsu | Onboarding dan validasi Admin |
| Provider non-mahasiswa sulit dikontrol | Kebijakan verifikasi dan tipe provider |
| Layanan melanggar kebijakan | Moderasi sebelum publikasi dan peninjauan ulang |
| Laporan layanan palsu atau spam | Validasi dan pembatasan pengiriman laporan |
| Layanan bermasalah tetap tayang | Fasilitas penonaktifan oleh Admin |
| Transaksi di luar platform | Order code, tracking, insentif, komisi rendah |
| Payment salah | Payment record, status, reference, audit |
| Laporan tidak akurat | Data payment/order terstruktur |
| Kode order ditebak | Random code + rate limit |
| Kebocoran data | Authorization + HTTPS + protection |
| Salah perhitungan komisi | Perhitungan backend berdasarkan snapshot harga order |
| Database tidak konsisten | FK, validation, transaction |
| Satu developer menjadi single point of failure | Dokumentasi + Git + pembagian pengetahuan |
| Scope terlalu besar | Prioritas Must/Should + Future Development |
| Requirement berubah saat coding | Change management melalui SRS |

---

# 23. ARSITEKTUR SISTEM KONSEPTUAL

Arsitektur awal:

```text
                    CUSTOMER
                       │
                       ▼
                 WEB / FRONTEND
                       │
                       ▼
                  BACKEND API
                       │
       ┌───────────────┼────────────────┐
       ▼               ▼                ▼
    SERVICE          ORDER          SERVICE REPORT
       │               │                │
       ▼               ▼                ▼
  MODERATION        PAYMENT         ADMIN REVIEW
       │               │                │
       └───────────────┼────────────────┘
                       ▼
                    DATABASE
                       ▲
                       │
           ┌───────────┴───────────┐
           │                       │
        PROVIDER                  ADMIN
           │                       │
           └───────────┬───────────┘
                       ▼
                 SUPERADMIN/DEV
```

Semua request yang membutuhkan akses khusus harus melalui authentication dan authorization.

---

# 24. ARTEFAK PENGEMBANGAN

Setelah SRS disepakati, artefak berikut wajib dibuat:

1. Business Flow Diagram.
2. Use Case Diagram.
3. Use Case Specification.
4. Activity Diagram.
5. DFD Level 0.
6. DFD Level 1.
7. ERD.
8. Database Schema.
9. Data Dictionary.
10. Role & Permission Matrix.
11. API/Endpoint Specification.
12. Backend Architecture.
13. UI/UX Wireframe.
14. Prototype.
15. Route Mapping.
16. Test Case.
17. Traceability Matrix.
18. Security Checklist.
19. Deployment Documentation.
20. Backup/Restore Documentation.
21. Service Moderation Flow.
22. Service Report Flow.

---

# 25. TRACEABILITY MATRIX AWAL

| Requirement | Use Case | Data | Backend | UI |
|---|---|---|---|---|
| FR-01 Katalog | Lihat Katalog | services | ServiceController | Catalog |
| FR-04 Order | Membuat Order | orders | OrderController | Order Form |
| FR-05 Code | Generate Order Code | orders | Order Service | Confirmation |
| FR-07 Tracking | Tracking Order | orders/status_logs | Tracking Controller | Tracking |
| FR-10 Login | Login | users | Auth | Login |
| FR-14 Jasa | Kelola Jasa | services | Service Controller | Provider |
| FR-15 Order Provider | Kelola Order | orders | Provider Order | Provider |
| FR-20 Provider | Validasi Provider | provider_profiles | Admin Provider | Admin |
| FR-21 Moderasi | Moderasi Jasa | services | Admin Service | Admin |
| FR-23 Payment | Kelola Payment | payments | Payment Service | Admin |
| FR-24 Commission | Kelola Komisi | commissions | Commission Service | Admin/Provider |
| FR-28 Report | Laporan | orders/payments/commissions | Report Service | Report |
| FR-29 Role | Kelola Role | users | Permission Layer | Superadmin |
| FR-34 Category | Kelola Kategori | categories | Category Controller | Admin |
| FR-35 Flexible Service | Pengajuan Jasa | services/categories | Provider Service | Provider |
| FR-36 Moderation | Approval Jasa | services | Admin Service | Admin |
| FR-37 Report Service | Melaporkan Layanan | service_reports | Service Report Controller | Public/Admin |
| FR-38 Deactivation | Menonaktifkan Jasa | services/audit_logs | Admin Service | Admin |

---

# 26. CHANGE MANAGEMENT

Setiap perubahan kebutuhan harus melalui proses:

```text
Usulan Perubahan
       ↓
Analisis Dampak
       ↓
Cek SRS
       ↓
Cek Business Flow
       ↓
Cek Use Case
       ↓
Cek ERD / Database
       ↓
Cek API
       ↓
Cek Backend
       ↓
Cek UI
       ↓
Cek Testing
       ↓
Disetujui?
   ├── Tidak → Ditunda
   └── Ya → Implementasi
```

Perubahan fitur tidak boleh hanya dilakukan pada frontend atau backend tanpa memperbarui artefak terkait.

---

# 27. PRINSIP PENGEMBANGAN MINGLE

MINGLE dikembangkan dengan prinsip:

1. **SRS menjadi sumber requirement utama.**
2. **Business Flow menjadi dasar pemodelan proses.**
3. **Use Case menjadi dasar fungsi aktor.**
4. **Activity Diagram menjadi dasar alur proses.**
5. **ERD menjadi dasar struktur data.**
6. **Database mengikuti ERD dan business rules.**
7. **API mengikuti fitur dan role.**
8. **Backend mengikuti API, database, dan business rules.**
9. **Frontend mengikuti Use Case dan kebutuhan UI.**
10. **Testing mengikuti acceptance criteria.**
11. **Security diterapkan pada seluruh lapisan sistem.**
12. **Pengembangan baru harus memiliki requirement yang jelas.**
13. **Layanan yang ditawarkan harus mengikuti kebijakan MINGLE.**
14. **Moderasi dan pelaporan menjadi bagian dari pengelolaan kualitas marketplace.**

---

# 28. STATUS DOKUMEN

Dokumen SRS versi 2.1 merupakan revisi dari SRS versi 2.0.

Dokumen ini menjadi baseline requirement untuk pengembangan MINGLE setelah disepakati oleh tim.

Dokumen dapat berubah apabila:

- Terdapat hasil validasi baru.
- Terdapat perubahan strategi bisnis.
- Terdapat perubahan kebutuhan pengguna.
- Terdapat kebutuhan teknis baru.
- Terdapat hasil pengujian yang mengharuskan perubahan desain.
- Terdapat evaluasi terhadap kebijakan layanan.

Setiap perubahan harus dicatat pada riwayat versi dan dianalisis dampaknya terhadap sistem.

---

**Akhir Dokumen**

**SRS MINGLE — Marketplace Jasa**  
**Versi 2.1 — Revisi Cakupan Layanan dan Baseline Pengembangan MVP**