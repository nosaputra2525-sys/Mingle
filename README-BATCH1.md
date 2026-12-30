# MINGLE · Batch 1 (fondasi data + design token)

Salin isi folder ini ke root proyek `C:\laragon\www\hm\mingle` (gabung, jangan hapus folder lain).

## 1. Database MySQL (Laragon)
Nyalakan Laragon, lalu buat database:
    mysql -u root -e "CREATE DATABASE mingle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
Ubah `.env`:
    APP_NAME=MINGLE
    APP_LOCALE=id
    APP_FAKER_LOCALE=id_ID
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=mingle
    DB_USERNAME=root
    DB_PASSWORD=
    SEED_DEMO_PASSWORD=isi-password-demo-lokal-anda
(`.env` tidak boleh masuk Git. Password demo hanya untuk lokal.)
Di `config/app.php` ubah `'timezone' => 'Asia/Jakarta'`.

## 2. Font dan CSS
    npm install
    npm install @fontsource-variable/inter
Tambahkan di `resources/js/app.js` (baris paling atas):
    import '@fontsource-variable/inter';
Tambahkan di `resources/css/app.css`, tepat di bawah `@import 'tailwindcss';`:
    @import './mingle.css';

## 3. Halaman pratinjau desain (hanya lokal)
Di `routes/web.php` tambahkan:
    if (app()->environment('local')) { Route::view('/design', 'design'); }

## 4. Jalankan
    php artisan migrate:fresh --seed
    php artisan test
    composer run dev
Buka http://localhost:8000/design (atau URL Laragon kamu).
