# Laporan Audit Batch 2 — Rekonstruksi Workflow & Logika Bisnis MINGLE

Tanggal: 31 Desember 2026  
Baseline: MINGLE 2.2 + Batch 1

---

## 1. Ringkasan Audit Workflow (18 Area)

Seluruh workflow utama pada `app/Services/*` dan controller terkait telah diaudit:

1. **Provider Onboarding (`ProviderAdminService`)**: Admin mencatat calon provider (`is_active=false`, `verification_status=pending`, password acak 48 karakter). Persetujuan mengaktifkan akun dalam `DB::transaction` dan mengirim tautan reset password. Penolakan wajib alasan >= 10 karakter.
2. **Profil Provider (`ProviderProfileService`)**: Hanya provider aktif dan `Approved` yang dapat mengubah `ProviderProfile`; `provider_type` dan `verification_status` tidak dapat diubah provider. Foto profil diproses ulang lewat `ImageUploadService`.
3. **Pembuatan & Moderasi Jasa (`ServiceModerationService`)**: Jasa baru selalu `pending`. Perubahan judul/deskripsi/kategori pada jasa `published` mengembalikan status ke `pending`. Perubahan harga/estimasi tidak memengaruhi pesanan lama karena order menyimpan snapshot.
4. **Guest & Customer Checkout (`OrderService`)**: Harga, judul jasa, `provider_id`, `order_code`, dan status awal `menunggu` selalu ditetapkan server dalam `DB::transaction`. `orders.user_id` hanya tertaut ke customer login yang sudah `verified`. Mode pemeliharaan memblokir pembuatan pesanan baru di layer service.
5. **Pembayaran Manual & Verifikasi (`PaymentService`)**: `claim()` dan `verify()` memakai `DB::transaction` + `lockForUpdate()` pada `Order` dan `Payment`. Nominal selalu diambil dari `orders.price`. `verify()` mencatat tepat satu `Commission` (`status='recorded'`) dengan `UniqueConstraintViolationException` guard pada `payments.reference`.
6. **Transisi Status Pesanan (`OrderStatusService`)**:
   ```text
   menunggu -> diterima | ditolak | dibatalkan
   diterima -> dikerjakan | dibatalkan
   dikerjakan -> selesai | dibatalkan
   ```
   Status akhir (`selesai`, `ditolak`, `dibatalkan`) terkunci. Penerimaan (`diterima`) mensyaratkan `PaymentStatus::Paid`. Pembatalan/penolakan setelah lunas otomatis mengubah `commissions.status` menjadi `void`.
7. **Komisi 3% & Pendapatan (`CommissionCalculator`, `ReportingService`)**: Dihitung dari `mingle.commission_bps` (300 bps) dengan pembulatan integer setengah ke atas dan disimpan ke kolom historis (`commission_rate`, `commission_amount`, `provider_net_amount`).
8. **Ulasan, Komplain, & Laporan Layanan (`ReviewService`, `ComplaintService`, `ServiceReportService`)**:
   - Ulasan hanya untuk pesanan `selesai`, 1 ulasan per pesanan (`lockForUpdate` + unique constraint).
   - Komplain dibatasi 1 komplain terbuka per pesanan (`baru`/`diproses`).
   - Laporan layanan menyimpan `reporter_hash` HMAC-SHA256 IP, dibatasi per jam, dan Admin dapat menonaktifkan jasa dalam transaksi yang sama saat status menjadi `resolved`.

---

## 2. Perbaikan yang Diterapkan pada Batch 2

1. **Penegakan Pemisahan Tugas Admin vs Superadmin di Layer Service**:
   - Sebelumnya, `OrderStatusService::authorize()`, `PaymentService::ensureStaff()`, `ServiceModerationService::ensureStaff()`, dan `ServiceReportService::handle()` masih mengizinkan `Superadmin` (`isStaff()`), meskipun route HTTP hanya mengizinkan `Admin`.
   - **Perbaikan**: Keempat service tersebut kini tegas mensyaratkan `Role::Admin` (konsisten dengan `ProviderAdminService` dan `ComplaintService`).
2. **Pencegahan `PaymentService::markFailed()` pada Pesanan Final**:
   - Sebelumnya `markFailed()` hanya memeriksa `PaymentStatus::Paid`, sehingga pesanan yang sudah `Dibatalkan`/`Ditolak` (`PaymentStatus::Cancelled`) masih berpotensi tertimpa menjadi `Failed`.
   - **Perbaikan**: Menambahkan penjagaan `$o->status->isFinal()` di `PaymentService::markFailed()`.
3. **Proteksi Race Condition pada Pembuatan Komplain (`ComplaintService::create`)**:
   - Sebelumnya pengecekan komplain terbuka dilakukan di luar transaksi.
   - **Perbaikan**: Membungkus `ComplaintService::create()` dalam `DB::transaction` dengan `lockForUpdate()` pada baris `Order`.
4. **Penambahan Test Workflow Batch 2** (`tests/Feature/Batch2WorkflowTest.php`):
   - Memverifikasi penolakan `Superadmin` di service bisnis Admin, penolakan `markFailed()` pada order final, siklus komplain baru setelah komplain lama selesai, serta keutuhan snapshot komisi historis 3% dan status `void` saat order dibatalkan.
