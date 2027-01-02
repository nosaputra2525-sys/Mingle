# Panduan Deployment Ubuntu Home Server — MINGLE

Panduan ini disusun khusus untuk **Ubuntu Server (Home Server)**, bukan VPS cloud. Pertimbangan utama home server:
- Resource perangkat terbatas (umumnya 2–4 vCPU, RAM 2–8 GB).
- Koneksi internet rumah sering berada di belakang **CGNAT / IP dinamis**.
- Risiko mati listrik atau restart perangkat rumah (perlu `systemd` auto-restart & backup eksternal).

---

## 1. Arsitektur Target
```text
Internet / LAN -> (Cloudflare Tunnel atau Port Forward 80/443) -> Nginx (HTTPS/TLS) -> PHP 8.3/8.5-FPM -> Laravel MINGLE -> MySQL/MariaDB
                                                                                                                  └─> Private Storage & Backup Eksternal
```

## 2. Persiapan Paket & Ekstensi PHP
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server unzip git curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath php8.3-opcache
```
*(Sesuaikan `php8.3` dengan versi PHP yang terpasang di Ubuntu, misal `php8.4` / `php8.5`.)*

## 3. Penyetelan Resource Home Server (PHP-FPM & OPcache)
Untuk home server dengan RAM 4 GB:
- **`/etc/php/8.3/fpm/pool.d/www.conf`**:
  ```ini
  pm = dynamic
  pm.max_children = 15
  pm.start_servers = 3
  pm.min_spare_servers = 2
  pm.max_spare_servers = 6
  pm.max_requests = 500
  ```
- **OPcache (`/etc/php/8.3/fpm/conf.d/99-mingle-opcache.ini`)**:
  ```ini
  opcache.enable=1
  opcache.memory_consumption=128
  opcache.interned_strings_buffer=16
  opcache.max_accelerated_files=10000
  opcache.validate_timestamps=0
  ```
  *(Saat update kode baru, jalankan `sudo systemctl reload php8.3-fpm` agar cache OPcache diperbarui.)*

## 4. Database MySQL/MariaDB Hak Minimal
```sql
CREATE DATABASE mingle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mingle_app'@'localhost' IDENTIFIED BY 'PASSWORD_ACAK_KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, SHOW VIEW, TRIGGER ON mingle.* TO 'mingle_app'@'localhost';

CREATE USER 'mingle_migrate'@'localhost' IDENTIFIED BY 'PASSWORD_MIGRASI_BERBEDA';
GRANT ALL PRIVILEGES ON mingle.* TO 'mingle_migrate'@'localhost';
FLUSH PRIVILEGES;
```

## 5. Instalasi Aplikasi, Build Aset, & Izin Direktori
```bash
sudo mkdir -p /var/www/mingle && sudo chown $USER:$USER /var/www/mingle
cd /var/www/mingle
# Salin / clone source code MINGLE ke /var/www/mingle
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
php artisan key:generate
```
Pastikan `.env` produksi berisi:
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.tld`
- `DB_USERNAME=mingle_app` (bukan `root`)
- `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- `CACHE_STORE=database` (atau `file`), `QUEUE_CONNECTION=database`
- `MAIL_MAILER=smtp` beserta kredensial SMTP valid
- Kosongkan seluruh `SEED_*`

Jalankan migrasi & seeder non-demo (JANGAN jalankan `DemoSeeder` atau `migrate:fresh`):
```bash
DB_USERNAME=mingle_migrate DB_PASSWORD='...' php artisan migrate --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=SiteSettingSeeder --force
php artisan mingle:buat-admin --role=superadmin
php artisan mingle:buat-admin --role=admin
php artisan optimize
php artisan mingle:cek-keamanan --strict
```
Izin direktori:
```bash
sudo chown -R $USER:www-data /var/www/mingle
sudo chmod -R u=rwX,g=rX,o= /var/www/mingle
sudo chmod -R g+w /var/www/mingle/storage /var/www/mingle/bootstrap/cache
```

## 6. Jaringan Home Server & HTTPS
- **Jika punya IP Publik**: buka port `80` dan `443` di `ufw` + router port-forwarding ke IP LAN Ubuntu, lalu pasang sertifikat TLS gratis via `certbot --nginx`.
- **Jika di belakang CGNAT (IndiHome/Biznet/dll. tanpa IP publik)**: gunakan **Cloudflare Tunnel (`cloudflared`)** menuju `http://127.0.0.1:80` Nginx lokal dan isi `TRUSTED_PROXIES=*` (atau IP `cloudflared` lokal) di `.env` agar HTTPS & IP asli pengunjung terbaca benar.

## 7. Queue Worker & Laravel Scheduler (`systemd`)
- **Queue Worker (`/etc/systemd/system/mingle-queue.service`)**:
  ```ini
  [Unit]
  Description=MINGLE Laravel Queue Worker
  After=network.target mysql.service

  [Service]
  User=www-data
  Group=www-data
  Restart=always
  RestartSec=5
  WorkingDirectory=/var/www/mingle
  ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600

  [Install]
  WantedBy=multi-user.target
  ```
- **Scheduler (`crontab -u www-data -e`)**:
  ```cron
  * * * * * cd /var/www/mingle && php artisan schedule:run >> /dev/null 2>&1
  ```

## 8. Backup Eksternal & Rollback
- Backup lokal otomatis harian pukul 02:00 (`mingle:backup`) menyimpan 14 arsip terbaru di `storage/app/private/backups`.
- **Wajib untuk Home Server**: salin backup keluar perangkat (mis. ke USB eksternal, NAS, atau cloud object storage dengan `rclone`) agar data tetap selamat jika SSD/HDD home server rusak.
- **Rollback Rilis**: simpan salinan folder rilis sebelumnya (`/var/www/mingle-prev`) atau tag Git; jika rilis baru bermasalah, aktifkan mode pemeliharaan, pulihkan kode & database backup (`mingle:restore`), lalu jalankan `php artisan optimize:clear` dan `sudo systemctl reload php8.3-fpm`.
