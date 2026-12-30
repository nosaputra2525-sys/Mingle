# MINGLE · Batch 7 (keamanan, backup, dokumentasi, UI interaktif) — paket kumulatif

Berisi semua perubahan batch 3 sampai 6. Ekstrak ke root proyek (timpa). `resources/css/mingle.css` dan `.env` kamu tidak disentuh.
File milikmu yang ikut berubah secara minimal: `bootstrap/app.php`, `config/filesystems.php` ('serve' => false), `routes/console.php` (jadwal backup), `.env.example`.

## Jalankan
    npm run fix:css                 (sekali saja bila belum)
    php artisan migrate:fresh --seed        (password per role dicetak di terminal bila .env tidak mengisinya)
    php artisan test                (harus 196 lulus)
    npm run build                   (atau npm run hp / composer run dev)
    php artisan mingle:cek-keamanan

## Baru
- UI liquid glass interaktif: resources/css/liquid.css dan resources/js/ui.js (lihat daftar efek di bawah).
- Keamanan: batas login per email lintas IP, Cache-Control no-store untuk halaman login, CSP/HSTS diuji, rute /storage Laravel dimatikan,
  pemindai kode (tanpa eval/exec, tanpa SQL dinamis, tanpa style/skrip inline), uji CSRF, uji N+1.
- Perintah: mingle:backup, mingle:restore, mingle:buat-admin, mingle:cek-keamanan. Backup harian terjadwal.
- Password demo per role: SEED_PASSWORD_ADMIN / _SUPERADMIN / _PROVIDER / _CUSTOMER (atau SEED_DEMO_PASSWORD, atau diacak dan dicetak).
- docs/: DEPLOYMENT, BACKUP-RESTORE, SECURITY, TRACEABILITY (otomatis), SRS-REVISI.

## Efek UI (semuanya mati bila "kurangi gerakan" aktif; efek pointer mati di layar sentuh)
Kilau spekuler mengikuti kursor, kartu miring 3D halus, tombol "tertarik" kursor + riak + kilat, header menebal saat digulir dengan lensa cair (Chromium desktop),
penanda navigasi cair yang meluncur antar menu, muncul-saat-digulir, angka dashboard menghitung naik, toast kaca, lihat/sembunyikan password,
tombol submit terkunci saat memproses (anti kirim ganda), isian bergaya cincin cahaya, stepper pesanan terisi mengalir,
gumpalan cahaya latar yang berubah bentuk, dan transisi halus antarhalaman (Chrome/Safari terbaru).

## Di Windows/Laragon untuk backup MySQL
Isi di .env bila mysqldump tidak ada di PATH:
    MYSQLDUMP_PATH=C:\laragon\bin\mysql\mysql-8.4.6-winx64\bin\mysqldump.exe
    MYSQL_PATH=C:\laragon\bin\mysql\mysql-8.4.6-winx64\bin\mysql.exe
