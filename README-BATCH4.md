# MINGLE · Batch 4 (sisi Customer) — paket kumulatif

Zip ini sudah memuat semua isi `mingle-patch.zip` sebelumnya (akses HP + batch 3), jadi cukup ekstrak yang ini ke root proyek (timpa).
File `resources/css/mingle.css` milikmu TIDAK ditimpa (kamu sudah menyesuaikan desainnya). `.env` juga tidak disentuh.

## 1. Perbaiki satu karakter di mingle.css (penting)
Baris 5 `resources/css/mingle.css` tertulis  `theme inline {`  tanpa tanda @. Akibatnya Tailwind mengabaikannya dan kelas
text-brand-ink, bg-brand-soft, border-line, dll. tidak ter-generate (halaman tanpa warna merek). Seharusnya:  `@theme inline {`
Cara cepat:   npm run fix:css     (npm run hp juga memperbaikinya otomatis)

## 2. Jalankan
    npm run fix:css
    php artisan migrate:fresh --seed
    php artisan test            (harus 98 lulus)
    npm run hp                  (atau composer run dev di laptop)

Akun demo (password = SEED_DEMO_PASSWORD di .env): alya@mingle.test (customer), aditya@mingle.test (provider),
rani@mingle.test dan dev@mingle.test (admin/superadmin). Seeder juga membuat 8 pesanan contoh dan 5 ulasan lewat service asli.

## 3. Halaman baru
/  (beranda) · /katalog (cari, kategori, harga, rating, urut, paginasi 9) · /jasa/{slug} (detail, ulasan, lapor)
/jasa/{slug}/pesan (form tanpa akun) · /lacak dan /pesanan/{kode} (status, instruksi transfer, "saya sudah transfer", ulasan)
/jadi-penyedia · /akun (riwayat pesanan customer, pesan ulang)

## 4. Keamanan yang diterapkan di batch ini
- Tebakan kode lewat form MAUPUN URL langsung sama-sama dibatasi (5 gagal -> terkunci 30 detik). Rute lacak juga throttle per IP.
- Pembuatan pesanan dibatasi 8 per 10 menit per IP; laporan 10 per jam per IP, plus batas per pelapor di service.
- Honeypot anti-bot pada form pesanan dan laporan. Semua keluaran di-escape Blade (diuji dengan judul berisi <script>).
- Pencarian memakai parameter binding dan karakter % _ di-escape; filter divalidasi dari daftar tetap.
- Halaman pelacakan tidak menampilkan email maupun nomor kontak customer.
- Tanpa style inline atau script inline, sehingga CSP produksi tidak memblokir halaman.

## 5. Opsional di .env (rekening tujuan transfer)
    MINGLE_BANK_NAME=BCA
    MINGLE_BANK_NUMBER=1234 5678 90
    MINGLE_BANK_HOLDER=MINGLE Indonesia
