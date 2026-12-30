# MINGLE · Batch 6 (Admin dan Superadmin) — paket kumulatif

Berisi semua perubahan batch 3 sampai 5 juga. Ekstrak ke root proyek (timpa). `resources/css/mingle.css` dan `.env` kamu tidak disentuh.
Satu file milikmu ikut diubah secara minimal: `bootstrap/app.php` (aturan redirect tamu ditambah /sistem dan /audit-log).

## Jalankan
    npm run fix:css                (sekali saja bila belum)
    php artisan migrate:fresh --seed
    php artisan test               (harus 168 lulus)
    npm run hp                     (atau composer run dev)

Login: rani@mingle.test dan dev@mingle.test di /admin/masuk (password = SEED_DEMO_PASSWORD).
Admin masuk ke /admin; Superadmin masuk ke /sistem. Keduanya SENGAJA terpisah (SRS 17.2).

## Admin (/admin)
Dashboard (grafik 14 hari) · Provider (catat calon dari Google Form, setujui/tolak, aktif/nonaktif) · Moderasi Jasa · Laporan Layanan
Pesanan (cari kode, filter, detail, batalkan) · Pembayaran (verifikasi, "transfer belum ditemukan") · Komisi (+CSV) · Komplain
Kategori · Laporan (+CSV) · Landing Page · Akun · Audit Log (/audit-log)

## Superadmin (/sistem)
Ikhtisar (kesehatan sistem, matriks hak akses) · Pengguna & Role · Konfigurasi (mode pemeliharaan) · Audit Log

## Aturan penting yang diuji
- Provider tidak mendaftar sendiri: Admin mencatat, akun nonaktif sampai disetujui, lalu provider membuat password lewat tautan email.
- Satu-satunya Admin atau Superadmin aktif tidak bisa dinonaktifkan atau diturunkan; tidak bisa mengubah role/menonaktifkan diri sendiri.
- Role provider hanya lewat onboarding. Admin tidak bisa mengelola akun Admin/Superadmin.
- Superadmin tidak punya akses operasi bisnis; Admin tidak punya akses /sistem.
- Persetujuan jasa dengan kata kunci kebijakan butuh konfirmasi eksplisit. Setiap alasan wajib diisi.
- Laporan/komisi hanya menghitung transaksi lunas; komisi pesanan yang ditolak = void. CSV aman dari injeksi rumus.
- Mode pemeliharaan memblokir pesanan baru di antarmuka DAN di service.
- Konten landing divalidasi (tautan harus https) dan di-escape saat tampil.
- Customer bisa mengajukan komplain dari halaman pesanannya; Admin menanganinya dengan status dan catatan.
