# MINGLE · Patch: akses HP + Batch 3 (logika bisnis)

Ekstrak ke root proyek (timpa). Tidak ada migration baru dan tidak ada package baru.
File `.env` kamu TIDAK disentuh oleh zip ini (skrip `npm run hp` yang merapikannya).

## A. Buka dari HP tanpa hosting
Syarat: laptop dan HP di Wi-Fi/hotspot yang sama, dan profil jaringan Windows = Private.

    npm run hp          build aset lalu jalankan server (paling stabil di HP)
    npm run hp:dev      server + Vite HMR (kode berubah langsung terlihat)
    npm run hp:reset    kembali ke mode laptop saja

Lalu buka alamat yang tercetak di terminal (contoh http://192.168.1.20:8000) di browser HP.
Jika IP yang terdeteksi salah adapter:  npm run hp -- --ip=192.168.1.20
Jika HP tidak bisa tersambung: jalankan PowerShell sebagai Administrator lalu
    netsh advfirewall firewall add rule name="MINGLE dev" dir=in action=allow protocol=TCP localport=8000,5173 profile=private

Keamanan saat dibuka ke jaringan: APP_DEBUG=true menampilkan detail error, dan portal /admin/masuk
terbuka untuk semua perangkat di jaringan itu. Pakai hotspot HP sendiri atau Wi-Fi rumah, jangan Wi-Fi umum/kampus,
dan ganti SEED_DEMO_PASSWORD dengan password kuat sebelum `php artisan migrate:fresh --seed`.

## B. Yang diperbaiki
- Dua test batch 2 yang gagal (salah membaca flash error di test, bukan di logika login).
- resources/css/app.css: urutan @import benar dan font Instrument Sans (eksternal) dibuang, sehingga Inter lokal terpakai.
- vite.config.js: tanpa font eksternal; host HMR dibaca dari .env (VITE_HMR_HOST).
- .env.example: default MINGLE (MySQL, locale id, SERVER_HOST, VITE_HMR_HOST).
- Tampilan HP: viewport-fit=cover, area aman layar berponi, target sentuh 44px, navbar tidak meluber.

## C. Batch 3: logika bisnis di server (app/Services)
OrderService, OrderStatusService, PaymentService, CommissionCalculator, ServiceModerationService,
ReviewService, ServiceReportService, OrderTrackingService, PolicyScreen, OrderCodeGenerator, config/mingle.php.
Total test: 78 (498 assertion). Jalankan:  php artisan test

## D. Bersih-bersih (opsional)
Hapus file sisa di root proyek: design.blade.php, resources/views/design.blade.php.overwritten-backup.
