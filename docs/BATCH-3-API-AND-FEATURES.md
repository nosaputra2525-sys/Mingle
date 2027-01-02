# Laporan Batch 3 — Penyempurnaan Fitur, Dashboard, & Evaluasi REST API MINGLE

Tanggal: 31 Desember 2026  
Baseline: MINGLE 2.2 + Batch 1 + Batch 2

---

## 1. Audit Fitur, Dashboard, & UI/UX

Seluruh area fitur Batch 3 telah diaudit terhadap source code aktual dan desain MINGLE 2.2:

| Area | Kondisi & Temuan Audit |
|---|---|
| **Katalog, Pencarian, Filter, Sorting, Pagination** (`CatalogController`) | Sudah mendukung pencarian `q` (wildcard `%`/`_` di-escape), filter `kategori`, `harga`, `rating`, sorting (`terbaru`, `termurah`, `termahal`, `rating`), dan paginasi `9` item per halaman dengan `withQueryString()`. Query memakai `Service::published()->withStats()->with(['provider', 'category'])` (tanpa N+1). |
| **Detail Jasa, Profil Provider, Portofolio** (`CatalogController::show`) | Menampilkan deskripsi, rating, estimasi hari, profil provider terverifikasi (tanpa membocorkan NIM/kontak), portofolio aktif terurut, 10 ulasan terbaru, dan form laporan layanan. |
| **Dashboard Customer** (`/akun`) | Menampilkan daftar pesanan milik akun terverifikasi beserta status order, status bayar, total, tautan detail, pesan ulang, serta tautan ke `/pengaturan-akun` (Batch 1). Empty state tersedia. |
| **Dashboard Provider** (`/provider`) | Menampilkan ringkasan order aktif, siap diterima, menunggu bayar, selesai, pendapatan bersih total & bulan ini, rating rata-rata, ringkasan jasa, serta akses ke Jasa, Pesanan, Pendapatan (CSV), Portofolio, Profil, dan Akun & Password. |
| **Dashboard Admin & Pengelolaan** (`/admin/*`) | Terpisah tegas dari Superadmin: verifikasi provider, moderasi jasa (dengan deteksi kata kunci kebijakan `PolicyScreen`), kategori, laporan layanan, pesanan, pembayaran, komisi, komplain, analitik (CSV aman dari formula injection), konten landing page, dan manajemen akun Customer/Provider. |
| **Dashboard Superadmin** (`/sistem/*`) | Ikhtisar kesehatan sistem (`SystemService::health()`), manajemen pengguna & perubahan role (`Customer`, `Admin`, `Superadmin` dengan proteksi admin/superadmin aktif terakhir), konfigurasi mode pemeliharaan, dan audit log. |
| **UI, Responsivitas, Aksesibilitas, & State** | Desain "liquid glass" MINGLE 2.2 dipertahankan utuh (`resources/css/mingle.css`, `resources/css/liquid.css`, `resources/js/ui.js`). Empty state, validasi error (`aria-invalid`, `aria-describedby`), `prefers-reduced-motion`, dan `prefers-reduced-transparency` telah terpasang. |

### Perbaikan Bug pada Batch 3
- **`ReportingService::byCategory()` dan `ReportingService::rows()`** ([app/Services/ReportingService.php](file:///c:/laragon/www/mingIeo/app/Services/ReportingService.php)):
  - **Masalah**: Ketika jasa atau profil provider di-*soft delete* (`deleted_at` terisi) setelah transaksi selesai/lunas, relasi `order.service` atau `order.provider` mengembalikan `null`, sehingga akses properti `$c->order->service->category` atau `$c->order->provider->display_name` berpotensi memicu galat *attempt to read property on null*.
  - **Solusi**: Menggunakan `withTrashed()` pada relasi `order.service` & `order.provider` serta *null-safe operator* (`?->`) dengan nilai fallback aman.

---

## 2. Evaluasi & Rekomendasi REST API (SRS 2.1 Bagian 8 vs SRS 1.0)

### Kondisi Aktual
- Aplikasi saat ini adalah **aplikasi web monolitik server-rendered (Laravel + Blade + Session/CSRF)**.
- Tidak ada file `routes/api.php` maupun endpoint `/api/v1/*` JSON yang terpasang. (Sesuai [SRS.md](../SRS.md) dan [SRS-REVISI.md](SRS-REVISI.md) butir #11, seluruh alur pada Bagian 8 SRS 2.1 telah diimplementasikan sebagai route web server-side.)

### Opsi & Konsekuensi Teknis
1. **Opsi A — Tetap Web Monolitik Server-Rendered (Direkomendasikan untuk MVP & Home Server)**
   - **Alasan**: Seluruh konsumen saat ini adalah browser desktop & mobile (`Customer`, `Provider`, `Admin`, `Superadmin`). Tidak ada aplikasi mobile native Android/iOS atau SPA terpisah.
   - **Keuntungan**: Permukaan serangan lebih kecil (tidak perlu mengelola token API/Sanctum/CORS lintas-origin), proteksi CSRF & session cookie `HttpOnly` aktif penuh, pemeliharaan lebih sederhana untuk Ubuntu Home Server.
   - **Konsekuensi**: Jika di kemudian hari dibutuhkan aplikasi mobile native atau integrasi eksternal, lapisan `routes/api.php` (`/api/v1/*`) perlu ditambahkan terpisah menggunakan *Service layer* yang sudah ada.
2. **Opsi B — Menambahkan Lapisan REST API (`/api/v1/*`) dengan Laravel Sanctum**
   - **Konsekuensi**: Membutuhkan penambahan paket autentikasi token (mis. `laravel/sanctum`), desain kontrak JSON + HTTP status code + format error seragam, rate limiter API terpisah, dokumentasi OpenAPI/Swagger, serta perluasan suite test API.

> **Status Kejujuran Implementasi**: Saat ini MINGLE **belum memiliki REST API JSON** (`/api/v1/*`) dan tidak mengklaim memilikinya. Jika Anda memutuskan memilih **Opsi B** (mis. untuk syarat tugas/aplikasi mobile), lapisan `/api/v1/*` dapat dibangun di atas `app/Services/*` yang sudah terstruktur tanpa mengubah logika bisnis inti.
