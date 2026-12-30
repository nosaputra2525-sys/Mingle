# MINGLE · Batch 5 (dashboard Provider) — paket kumulatif

Berisi semua perubahan batch 3 dan 4 juga, jadi cukup ekstrak zip ini ke root proyek (timpa).
`resources/css/mingle.css` dan `.env` kamu tidak disentuh.

## Jalankan
    npm run fix:css                (sekali saja bila belum; memperbaiki "theme inline" -> "@theme inline")
    php artisan migrate:fresh --seed
    php artisan test               (harus 133 lulus)
    npm run hp                     (atau composer run dev)
Login provider: aditya@mingle.test di /provider/masuk (password = SEED_DEMO_PASSWORD).

## Halaman provider (/provider)
Dashboard · Jasa Saya (ajukan, ubah, aktif/nonaktif, ajukan ulang, arsip) · Pesanan (daftar, filter, detail, terima/tolak/kerjakan/selesai)
Pendapatan & Laporan (periode, komisi 3%, unduh CSV) · Portofolio (unggah gambar, urutan, arsip) · Profil (foto, keahlian)

## Keamanan yang diterapkan
- Jasa/pesanan/portofolio provider lain selalu 404, termasuk saat form dikirim (kepemilikan dicek sebelum validasi).
- Unggahan gambar: jenis file dibaca dari ISI file; hanya JPG/PNG/WebP; maks 2 MB dan 20 juta piksel; gambar di-decode lalu
  di-encode ulang (kode tersisip dan metadata hilang); nama file acak; disimpan di storage/app/private (bukan folder publik);
  disajikan lewat /media/{id} dengan nosniff dan CSP sandbox; gambar hanya publik bila item aktif milik provider aktif dan terverifikasi.
- CSV pendapatan aman dari injeksi rumus (sel berawalan = + - @ diberi tanda petik).
- Kontak dan email customer hanya terlihat oleh provider pemilik pesanan; NIM dan kontak provider tidak tampil di halaman publik.
- Tipe provider, status verifikasi, dan status jasa tidak bisa diubah lewat form.

## Catatan
PHP harus punya ekstensi GD dan fileinfo (aktif di Laragon secara bawaan). Cek: php -m | findstr /i "gd fileinfo"
