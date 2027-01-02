# Laporan Audit Batch 1 — Rekonstruksi Fondasi & Arsitektur MINGLE

Tanggal: 31 Desember 2026  
Baseline: MINGLE 2.2 (`c:\laragon\www\mingIeo`)  
Sumber kebenaran:
- **SRS 2.1 (Original Planning / Baseline Requirements)**: [srs lama.md](../srs%20lama.md)
- **SRS 1.0 (As-Built Documentation)**: [SRS.md](../SRS.md)
- **Usulan Revisi**: [SRS-REVISI.md](SRS-REVISI.md)
- **Matriks Traceability**: [TRACEABILITY.md](TRACEABILITY.md)

---

## 1. Perbandingan SRS 2.1 vs SRS 1.0 vs Implementasi Aktual

| Area | SRS 2.1 (`srs lama.md`) | SRS 1.0 (`SRS.md`) & Implementasi Aktual | Status Batch 1 |
|---|---|---|---|
| **Akun Customer** | 1.4.2 menyatakan "Akun Customer" di luar MVP (hanya guest checkout) | `Customer` opsional: guest checkout tetap jalur utama (`orders.user_id` nullable), customer boleh daftar/login (`/masuk`, `/daftar`, `/akun`) dan pesanan lama bertaut setelah verifikasi email (`EmailVerificationController`) | Dipertahankan sesuai SRS 1.0 & SRS-REVISI #1 |
| **Pemisahan Admin & Superadmin** | 1.4.1.D Superadmin fokus teknis; 1.4.1.C Admin fokus operasi | Terpisah tegas di `routes/web.php` + `EnsureRole`: Admin (`/admin/*`), Superadmin (`/sistem/*`), Audit Log (`/audit-log`) | Terpenuhi & konsisten |
| **Onboarding Provider** | 2.2 / FR-09 / FR-19: onboarding Google Form -> validasi Admin -> aktivasi | Admin mencatat calon provider (`/admin/provider`), status `pending`, setelah disetujui mengirim tautan atur password | Terpenuhi (Batch 2 audit workflow detail) |
| **Ganti Password saat Login & Edit Profil Sendiri** | FR-12 (profil provider); akun umum belum dirinci untuk semua role | Sebelum Batch 1: hanya `ProviderProfile` (`/provider/profil`); Customer, Admin, Superadmin belum punya edit profil dasar & belum ada ganti password saat login untuk semua role | **Ditambahkan di Batch 1** (`/pengaturan-akun`) |
| **REST API (Bagian 8 SRS 2.1)** | Bagian 8 mencontohkan `/api/services`, `/api/orders`, `/api/provider/*`, `/api/admin/*`, `/api/system/*` | Belum ada `routes/api.php`; seluruh endpoint berjalan sebagai web route berbasis session & Blade | Dicatat untuk evaluasi & rekomendasi pada **Batch 3** |
| **Pembayaran & Komisi 3%** | 13.1 & FR-23/24: manual transfer, verifikasi Admin, komisi 3% | `payments` (1:1 `orders`) + `commissions` (`300 bps`, status `recorded`/`void`) | Fondasi DB & model valid (workflow diaudit mendalam di **Batch 2**) |
| **Pelaporan Layanan & Moderasi** | FR-34 s/d FR-38 | `categories`, `services`, `service_reports` (HMAC IP hash), moderasi Admin | Terimplementasi (penomoran duplikat di SRS 2.1 tercatat di `SRS-REVISI.md`) |
| **Audit Log** | FR-33: append-only, tidak boleh diubah/dihapus | `AuditLog` memblokir `update()` dan `delete()` (`LogicException`), menyimpan `ip_hash` HMAC | Terpenuhi |
| **Target Performa** | NFR-12 (<= 3 detik), NFR-13 (100 concurrent users) | Belum ada benchmark terukur di repositori | Dijadwalkan untuk pengukuran & skrip benchmark pada **Batch 4** |

---

## 2. Audit Fondasi & Arsitektur (Batch 1)

### 2.1 Struktur Direktori, Penamaan, & Kompatibilitas
- **Stack terdeteksi**: PHP 8.5.13, Laravel Framework 13.42.0, Node.js, Vite 8.3.8, Tailwind CSS 4.3.5 (`@tailwindcss/vite`).
- **Arsitektur**: Controller tipis (`app/Http/Controllers/*`), validasi terpisah di `app/Http/Requests/*`, logika bisnis & transaksi di `app/Services/*`, enum bertipe di `app/Enums/*`, komponen Blade di `resources/views/components/*`.
- **Masalah ditemukan & diperbaiki di Batch 1**:
  1. **Duplikasi guest redirect**: `bootstrap/app.php` (`$middleware->redirectGuestsTo`) dan `app/Providers/AppServiceProvider.php` (`Authenticate::redirectUsing`) mendefinisikan logika redirect portal yang sama. Duplikasi di `AppServiceProvider.php` telah dihapus sehingga `bootstrap/app.php` menjadi satu-satunya sumber kebenaran.
  2. **File sisa non-kode di repositori**:
     - `config/Untitled-1.json` (berisi cache hasil PHPUnit) — dihapus.
     - `resources/views/design.blade.php.overwritten-backup` — dihapus.
     - Catatan: folder `.restore-preview/` masih ada di root proyek; dibiarkan sementara agar tidak menghapus referensi pratinjau lokal milik pengguna tanpa persetujuan eksplisit.

### 2.2 Database, Migrasi, Relasi, Foreign Key, & Index
- **21 file migrasi** telah diperiksa:
  - Foreign key memakai `restrictOnDelete()` pada entitas bisnis kritis (`orders -> services`, `orders -> provider_profiles`, `payments -> orders`, `services -> provider_profiles`, `services -> categories`, `provider_profiles -> users`) dan `nullOnDelete()` pada referensi aktor/opsional (`orders.user_id`, `audit_logs.user_id`, `media`).
  - Unique constraint terpasang pada `users.email`, `orders.order_code`, `payments.order_id`, `payments.reference`, `categories.slug`, `services.slug`, `provider_profiles.user_id`.
  - Index status & pencarian terpasang pada `users.role`, `provider_profiles.verification_status`, `services(status, category_id)`, `orders(provider_id, status)`, `orders.status`, `orders.customer_email`, `payments.status`, `audit_logs(entity_type, entity_id)`, `audit_logs.created_at`.
- Tidak ditemukan migrasi destruktif maupun kebutuhan perubahan skema di Batch 1.

### 2.3 Autentikasi, Role, Permission, & Keamanan Fondasi
- **3 Portal Login Terpisah** (`App\Support\Portal`): `/masuk` (customer), `/provider/masuk` (provider), `/admin/masuk` (admin & superadmin) dengan pesan error seragam untuk mencegah user enumeration dan *timing equalizer* (`Hash::check` dummy).
- **Rate Limiting**: `auth-ip` (30/menit), per-email+IP+portal (5/60s), per-email (20/jam), `register` (10/jam), `order` (8/10 menit), `track` (60/menit), `report` (10/jam), `password-reset` (5/menit).
- **Mass Assignment**: `User::$fillable` hanya `['name', 'email', 'phone', 'password']`; `role` dan `is_active` dikunci dari mass assignment.
- **Security Headers** (`SecurityHeaders` middleware): `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `CORP`, `Cache-Control: no-store, private` untuk user login, serta `HSTS` + `CSP` di mode `production`.

### 2.4 Fitur Tambahan Batch 1: Edit Profil Sendiri & Ganti Password Saat Login
- **Route baru** (dilindungi `auth`, `EnsureRole::class.':customer,provider,admin,superadmin'`, `NoIndex`):
  - `GET /pengaturan-akun` (`account.settings`)
  - `PUT /pengaturan-akun/profil` (`account.settings.profile`, `throttle:20,1`)
  - `PUT /pengaturan-akun/password` (`account.settings.password`, `throttle:10,1`)
- **Authorization & Security**:
  - `EnsureRole` memastikan akun wajib `is_active === true` dan khusus `Provider` wajib memiliki `providerProfile->isApproved()`.
  - `UpdateOwnProfileRequest` hanya memvalidasi `name` dan `phone`; `email`, `role`, `is_active` diabaikan.
  - `ChangePasswordRequest` mewajibkan `current_password:web`, konfirmasi password, `different:current_password`, dan aturan `Password::defaults()` (min 10 karakter, huruf & angka).
  - `AccountService::changeOwnPassword()` merotasi `remember_token` dalam `DB::transaction`, controller me-regenerate session, dan aktivitas dicatat ke `AuditLog` tanpa menyertakan password.
- **UI**: Memakai komponen MINGLE 2.2 (`panel`, `x-field`, `x-button`) dengan layout dinamis per role (`layouts.public`, `layouts.provider`, `layouts.staff`).

---

## 3. Daftar Risiko & Tindak Lanjut (Batch 2–4)

| Risiko | Dampak | Rencana Penanganan |
|---|---|---|
| **Keputusan REST API** | SRS 2.1 Bagian 8 mencantumkan `/api/*`, sedangkan SRS 1.0 hanya web route | Audit & rekomendasi teknis sebelum keputusan pengguna pada **Batch 3** |
| **Workflow Order, Payment, & Komisi** | Konsistensi transisi status, race condition, refund manual, dan laporan | Audit mendalam & penguatan test workflow pada **Batch 2** |
| **Mail & Queue di Produksi** | Lokal memakai `MAIL_MAILER=log`; queue worker & scheduler belum aktif otomatis | Dokumentasi & kesiapan `systemd` / Nginx / PHP-FPM Ubuntu Home Server pada **Batch 4** |
| **Benchmark 100 Concurrent Users & < 3s** | Belum ada hasil pengukuran beban nyata | Pengukuran & penyediaan skrip benchmark pada **Batch 4** |
| **Folder `.restore-preview/`** | Masih berada di root repositori (bukan runtime aplikasi) | Konfirmasi pengguna apakah boleh dihapus atau dipertahankan |
