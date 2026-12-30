# Panduan Deployment MINGLE

Panduan ini untuk satu server Ubuntu 24.04 (VPS) dengan Nginx, PHP 8.3-FPM, dan MySQL 8. Untuk demo di laptop cukup `npm run hp`
(lihat README); jangan memakai mode itu untuk pengguna sungguhan.

> Aturan emas: situs hanya dibuka ke publik dengan **HTTPS**, `APP_DEBUG=false`, `APP_ENV=production`, dan tanpa data demo.

## 1. Persiapan server
```bash
sudo apt update && sudo apt upgrade -y
sudo adduser deploy && sudo usermod -aG sudo deploy        # jangan bekerja sebagai root
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
sudo apt install -y nginx mysql-server unzip git \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
# Composer: ikuti https://getcomposer.org/download/ ; Node 20+ hanya diperlukan bila build aset di server.
```
Matikan login SSH dengan password (pakai kunci SSH) dan pasang `fail2ban` bila memungkinkan.

## 2. Database dengan hak minimal
```sql
CREATE DATABASE mingle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- User aplikasi: hanya DML (tidak bisa DROP/ALTER).
CREATE USER 'mingle_app'@'localhost' IDENTIFIED BY 'GANTI-PASSWORD-ACAK-PANJANG';
GRANT SELECT, INSERT, UPDATE, DELETE ON mingle.* TO 'mingle_app'@'localhost';
-- User migrasi: dipakai hanya saat rilis.
CREATE USER 'mingle_migrate'@'localhost' IDENTIFIED BY 'GANTI-PASSWORD-LAIN';
GRANT ALL PRIVILEGES ON mingle.* TO 'mingle_migrate'@'localhost';
-- Backup (mysqldump --single-transaction) memerlukan SELECT, SHOW VIEW, dan TRIGGER:
GRANT SHOW VIEW, TRIGGER ON mingle.* TO 'mingle_app'@'localhost';
```
Jangan pernah memakai `root` untuk aplikasi (`mingle:cek-keamanan` akan menandainya).

## 3. Kode dan konfigurasi
```bash
sudo mkdir -p /var/www/mingle && sudo chown deploy:deploy /var/www/mingle
git clone URL-REPOSITORY /var/www/mingle && cd /var/www/mingle
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # atau build di laptop lalu unggah folder public/build
cp .env.example .env && php artisan key:generate
```
Isi `.env` di server (JANGAN di repository):
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainmu.id
APP_LOCALE=id
DB_CONNECTION=mysql
DB_DATABASE=mingle
DB_USERNAME=mingle_app
DB_PASSWORD=...
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
MAIL_MAILER=smtp
MAIL_HOST=...        # penyedia SMTP; atur SPF dan DKIM pada domain
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=noreply@domainmu.id
MINGLE_BANK_NAME=BCA
MINGLE_BANK_NUMBER=...
MINGLE_BANK_HOLDER=...
TRUSTED_PROXIES=*    # hanya bila di belakang Cloudflare/proxy; kosongkan bila Nginx langsung menghadapi internet
```
Hapus/kosongkan semua `SEED_*`. Seeder demo tidak akan jalan di produksi, tetapi variabel itu tidak boleh ada.

Migrasi memakai user migrasi, lalu **tanpa** `--seed`:
```bash
DB_USERNAME=mingle_migrate DB_PASSWORD='...' php artisan migrate --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=SiteSettingSeeder --force
php artisan mingle:buat-admin --role=superadmin      # password diminta di terminal
php artisan mingle:buat-admin --role=admin
php artisan optimize
```
Izin berkas: kode dimiliki `deploy`, hanya `storage/` dan `bootstrap/cache/` yang bisa ditulis `www-data`.
```bash
sudo chown -R deploy:www-data . && sudo chmod -R u=rwX,g=rX,o= .
sudo chmod -R g+w storage bootstrap/cache
```

## 4. Nginx dan HTTPS
`/etc/nginx/sites-available/mingle`:
```nginx
server {
    listen 80;
    server_name domainmu.id www.domainmu.id;
    root /var/www/mingle/public;
    index index.php;
    server_tokens off;
    client_max_body_size 3m;            # unggahan gambar maksimal 2 MB

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ ^/index\.php(/|$) {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \.php$ { return 404; }               # hanya index.php yang boleh dieksekusi
    location ~ /\.(?!well-known) { deny all; }      # .env, .git, dst.
}
```
```bash
sudo ln -s /etc/nginx/sites-available/mingle /etc/nginx/sites-enabled/ && sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d domainmu.id -d www.domainmu.id --redirect
```
Header keamanan (CSP, HSTS, X-Frame-Options, dll.) sudah dikirim aplikasi; jangan menduplikasinya di Nginx.

## 5. Penjadwal (backup harian)
```bash
sudo -u www-data crontab -e
* * * * * cd /var/www/mingle && php artisan schedule:run >> /dev/null 2>&1
```
Antrean tidak diperlukan (email dikirim langsung). Bila nanti memakai antrean, jalankan `php artisan queue:work` lewat Supervisor.

## 6. Pemeriksaan setelah deploy
```bash
php artisan mingle:cek-keamanan --strict       # harus tanpa "BERMASALAH" dan "PERHATIAN"
curl -sI https://domainmu.id/.env | head -1      # harus 404 atau 403
curl -sI https://domainmu.id/design | head -1    # harus 404 (hanya ada di lokal)
curl -sI https://domainmu.id/storage/media/x.jpg | head -1   # harus 404
```
Lalu periksa dari luar: https://www.ssllabs.com/ssltest/ (target A), https://securityheaders.com/ (target A), dan coba alur lengkap:
pesan sebagai tamu, verifikasi pembayaran sebagai Admin, terima dan selesaikan sebagai provider, tinggalkan ulasan.

## 7. Memperbarui (rilis berikutnya)
```bash
cd /var/www/mingle && php artisan mingle:backup          # SELALU backup dulu
git pull && composer install --no-dev --optimize-autoloader && npm ci && npm run build
DB_USERNAME=mingle_migrate DB_PASSWORD='...' php artisan migrate --force
php artisan optimize && sudo systemctl reload php8.3-fpm
```
**Rollback:** `git checkout TAG-SEBELUMNYA`, ulangi `composer install` dan `npm run build`, lalu bila migrasi baru bermasalah
`DB_USERNAME=mingle_migrate DB_PASSWORD='...' php artisan mingle:restore NAMA-BACKUP --force` (lihat BACKUP-RESTORE.md).

## 8. Uji beban (NFR-12 dan NFR-13)
Jalankan dari mesin lain terhadap server **milikmu sendiri**, jangan ke situs orang lain. Contoh k6 (`npm i -g k6` atau paket resmi):
```js
import http from 'k6/http'; import { sleep, check } from 'k6';
export const options = { vus: 100, duration: '2m', thresholds: { http_req_duration: ['p(95)<3000'], http_req_failed: ['rate<0.01'] } };
export default function () {
  for (const p of ['/', '/katalog', '/katalog?q=desain', '/lacak']) { check(http.get(`https://domainmu.id${p}`), { ok: (r) => r.status === 200 }); }
  sleep(1);
}
```
Lulus bila p95 di bawah 3 detik dan galat di bawah 1%. Catat hasilnya sebagai bukti NFR-12/NFR-13 untuk dosen.
Pembatas laju per IP (`throttle`) akan membuat satu IP uji mendapat 429 pada jalur tertentu; itu perilaku yang diharapkan.

## 9. Privasi dan retensi (SRS bagian 21)
Retensi belum ditetapkan SRS. Usulan: data pesanan 2 tahun, laporan layanan dan komplain 1 tahun setelah selesai, audit log 2 tahun,
backup 14 hari berjalan plus satu per bulan selama 6 bulan. Siapkan halaman Kebijakan Privasi sebelum peluncuran.
