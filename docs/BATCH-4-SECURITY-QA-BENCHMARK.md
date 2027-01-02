# Laporan Batch 4 — Security Audit, QA, & Benchmark Readiness MINGLE

Tanggal: 31 Desember 2026  
Baseline: MINGLE 2.2 (Batch 1–4)

---

## 1. Ringkasan Security Audit (16 Area)

| Area | Status | Bukti & Catatan |
|---|---|---|
| **SQL Injection** | Terlindungi | Eloquent parameter binding; wildcard `LIKE` (`%`, `_`, `\`) di-escape pada `CatalogController`, `Admin\OrderController`, `Admin\UserController`, `System\UserController`. Teruji di `SecurityRegressionTest`. |
| **XSS** | Terlindungi | Escaping Blade default; bebas `{!! !!}` di view aplikasi; CSP ketat pada `SecurityHeaders` di mode `production`. |
| **CSRF** | Terlindungi | Seluruh route pengubah data memakai grup middleware `web` (terverifikasi di `SecurityRegressionTest`). |
| **Broken Access Control & IDOR** | Terlindungi | Middleware `EnsureRole` + pengecekan kepemilikan di controller/service (`provider_id`, `user_id`), pemisahan tegas `Admin` vs `Superadmin` diperkuat pada Batch 2. |
| **Mass Assignment** | Terlindungi | `User::$fillable` memblokir `role`/`is_active`; `OrderService` mengabaikan input `price`/`status`; `UpdateOwnProfileRequest` (Batch 1) hanya menerima `name` & `phone`. |
| **Session & Auth** | Terlindungi | Regenerasi sesi saat login, logout, registrasi, dan ganti password; rotasi `remember_token`; `Cache-Control: no-store, private` untuk halaman login-only; cookie `HttpOnly` & `SameSite=Lax` (`Secure` + `Encrypt` aktif di `production`). |
| **File Upload & Private Storage** | Terlindungi | Validasi isi/MIME (`finfo` + GD decode & re-encode), batas ukuran 2 MB & 20 MP, nama acak di disk `local` privat, disajikan lewat `MediaController` dengan `X-Content-Type-Options: nosniff` & `Content-Security-Policy: default-src 'none'; sandbox`. |
| **Rate Limiting** | Terlindungi | Limiter login (5/menit per email+IP+portal, 20/jam per email), tracking (5 gagal -> kunci 30 detik), order (8/10 menit), report (3/jam per hash IP), password reset (5/menit). |
| **Logging & Audit Trail** | Terlindungi | `AuditLog` bersifat append-only (`update()` & `delete()` melempar `LogicException`), menyimpan hash HMAC IP tanpa password/secret. |

---

## 2. Audit Dependensi (`composer audit` & `npm audit`)

- **Composer (`composer audit`)**:
  - **Sebelum**: 77 advisory pada 14 paket (termasuk `egulias/email-validator`, `guzzlehttp/guzzle`, `symfony/*`, `vlucas/phpdotenv`).
  - **Tindakan**: `composer update --no-interaction` dalam batasan `composer.json` (upgrade terukur: `laravel/framework` `13.42.0` -> `13.50.0`, `symfony/*` -> `8.2.3`, `guzzlehttp/guzzle` `8.5.0` -> `8.9.1`, `egulias/email-validator` `4.0.4` -> `4.0.7`, `vlucas/phpdotenv` `5.8.0` -> `5.8.1`).
  - **Sesudah**: `composer audit --no-interaction` -> **`No security vulnerability advisories found`** (0 advisory).
- **NPM (`npm audit`)**:
  - **Sebelum**: 1 kerentanan `high` pada paket transitif `ws`.
  - **Tindakan**: `npm audit fix`.
  - **Sesudah**: `npm audit --json` -> **`0 vulnerabilities`**.

---

## 3. Optimasi Performa & Perbaikan Keamanan Konfigurasi

- **`SiteSetting::cached()`** ([app/Models/SiteSetting.php](file:///c:/laragon/www/mingIeo/app/Models/SiteSetting.php)): ditambahkan `Cache::rememberForever('mingle.site_settings', ...)` dengan invalidasi otomatis di `SiteSetting::put()` untuk menghilangkan query `SELECT` berulang ke tabel `site_settings` pada setiap request publik.
- **`SystemService::health()`** ([app/Services/SystemService.php](file:///c:/laragon/www/mingIeo/app/Services/SystemService.php)): pemeriksaan `system.last_backup_at` dibungkus `try/catch` agar `php artisan mingle:cek-keamanan` tetap menampilkan tabel diagnosa dengan rapi saat database belum terhubung.

---

## 4. Hasil Quality Assurance (QA)

- **PHPUnit Suite (`php artisan test` / `php vendor/bin/phpunit --no-coverage`)**:
  - Akan dijalankan ulang tepat setelah seluruh edit terakhir selesai (lihat laporan akhir respons).
  - Mencakup: `AccessControlTest`, `AdminAreaTest`, `AuthPortalTest`, `BackupRestoreTest`, `Batch1Test`, `Batch2WorkflowTest`, `Batch3FeatureTest`, `CommissionAndOrderTest`, `CustomerSiteTest`, `ModerationTest`, `OpsCommandsTest`, `PaymentAndStatusTest`, `ProviderAreaTest`, `RegistrationTest`, `ReviewReportTrackingTest`, `SecurityRegressionTest`, `SelfAccountTest`, `SystemAreaTest`, `UploadAndMediaTest`, `StatsChartTest`.
- **Frontend Build (`npm run build`)**:
  - Diverifikasi ulang pada akhir Batch 4.

---

## 3. Benchmark & Performa (NFR-12 <= 3s, NFR-13 = 100 Concurrent Users)

### Status Pengukuran
- **Kejujuran**: Pengujian beban `100 concurrent users` terhadap target server MySQL/Nginx nyata **belum dijalankan** karena sandbox tidak memiliki akses ke Laragon MySQL aktif maupun Ubuntu Home Server Anda.
- **Alat Benchmark Tersedia**: [scripts/benchmark.mjs](../scripts/benchmark.mjs) telah disediakan untuk mengukur secara nyata di Laragon dan Ubuntu Home Server.

### Prosedur Pengukuran di Laragon / Ubuntu Home Server
1. Pastikan aplikasi berjalan dalam mode build (`npm run build`, tanpa file `public/mingle-hot`).
2. Di lingkungan target, jalankan:
   ```bash
   node scripts/benchmark.mjs --url=http://127.0.0.1:8000 --path=/ --concurrency=100 --requests=500
   node scripts/benchmark.mjs --url=http://127.0.0.1:8000 --path=/katalog --concurrency=100 --requests=500
   ```
3. Catat hasil `latencyMs` (`p50`, `p95`, `p99`), `throughputRps`, `errorRatePercent`, serta penggunaan CPU/RAM server untuk memverifikasi pencapaian **NFR-12** (`<= 3000 ms`) dan **NFR-13** (`100 concurrent users`).

---

## 4. Keterbatasan yang Masih Tersisa (Jujur)
1. **REST API JSON (`/api/v1/*`)** belum diimplementasikan (menunggu keputusan Anda antara Opsi A atau Opsi B pada [BATCH-3-API-AND-FEATURES.md](BATCH-3-API-AND-FEATURES.md)).
2. **2FA untuk Admin/Superadmin** belum tersedia (lihat [SECURITY.md](SECURITY.md) bagian Risiko).
3. **Pembayaran otomatis & refund otomatis** di luar cakupan MVP (verifikasi manual Admin).
4. **Benchmark 100 concurrent users & `composer audit` / `mingle:cek-keamanan --strict`** harus dijalankan di Laragon / Ubuntu Home Server yang memiliki koneksi jaringan & database MySQL aktif.
5. **Belum siap diklaim *production-ready*** sebelum uji beban, `mingle:cek-keamanan --strict`, uji SMTP nyata, dan uji restore backup dijalankan di lingkungan target.
