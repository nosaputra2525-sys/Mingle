# MINGLE · Batch 2 (autentikasi dan hak akses)

Ekstrak zip ke root proyek (gabung). Zip ini MENIMPA 5 file; kalau kamu pernah mengubahnya, gabungkan manual:
`routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Enums/Role.php`, `app/Models/AuditLog.php`, `resources/views/design.blade.php`.
Tidak ada package baru dan tidak ada migration baru.

## Jalankan
    php artisan optimize:clear
    php artisan route:list --except-vendor
    php artisan test
    composer run dev

## Tiga pintu masuk
| Siapa | Alamat | Akun demo |
|---|---|---|
| Customer | /masuk (daftar: /daftar) | alya@mingle.test |
| Provider | /provider/masuk | aditya@mingle.test |
| Admin dan Superadmin | /admin/masuk | rani@mingle.test, dev@mingle.test |
Password demo = nilai SEED_DEMO_PASSWORD di .env (atau yang tercetak saat `migrate:fresh --seed`).

## Email di lokal
Dengan MAIL_MAILER=log, email verifikasi dan reset password tidak benar-benar terkirim. Tautannya ada di `storage/logs/laravel.log`
(cari "verifikasi" atau "atur-ulang-password"). Untuk produksi isi MAIL_* dengan SMTP asli.

## Yang diterapkan
- Tiga portal terpisah. Salah portal, salah password, dan akun tidak ada memberi pesan yang sama.
- Provider hanya bisa masuk bila akun aktif DAN terverifikasi Admin. Akun yang dinonaktifkan langsung dikeluarkan saat request berikutnya.
- Maksimal 5 percobaan login per email+IP+portal, lalu terkunci 60 detik.
- Role dicek di server (EnsureRole): role lain mendapat 403, tamu diarahkan ke pintu masuk yang sesuai.
- Pendaftaran selalu membuat role customer. Pesanan tamu terhubung ke akun hanya setelah email diverifikasi.
- Header keamanan di semua halaman; HSTS dan CSP aktif di produksi.
- Setiap login, logout, pendaftaran, verifikasi, dan reset password tercatat di audit log.
