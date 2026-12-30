# Backup dan Restore (SRS 4.6)

## Yang dibackup
- **Database** (wajib): `php artisan mingle:backup` menulis `storage/app/private/backups/mingle-AAAAMMDD-JJMMDD.sql.gz`
  (MySQL/MariaDB lewat `mysqldump --single-transaction`; SQLite lewat salinan berkas).
- **File unggahan** (foto profil dan portofolio): `php artisan mingle:backup --files` menambah `...-files.zip`.
- Backup dijalankan otomatis tiap hari 02:00 bila penjadwal aktif (lihat DEPLOYMENT.md bagian 5). Yang tersimpan: 14 terbaru (ubah di `config/mingle.php`).
- Setiap backup diperiksa isinya; berkas rusak langsung dihapus dan perintah gagal. Waktu backup terakhir tampil di **Ikhtisar Sistem**.

## Aturan penting
1. **Salin keluar server.** Backup yang hanya ada di server yang sama ikut hilang saat server rusak. Contoh: `scp`/`rclone` harian ke penyimpanan lain.
2. Berkas backup berisi data pribadi: simpan di tempat terenkripsi dan batasi aksesnya.
3. Password database tidak pernah dikirim sebagai argumen perintah (dipakai lewat variabel `MYSQL_PWD`), jadi tidak terlihat di daftar proses.
4. Di Windows/Laragon isi `MYSQLDUMP_PATH` dan `MYSQL_PATH` di `.env` dengan path penuh, misalnya
   `C:\laragon\bin\mysql\mysql-8.4.6-winx64\bin\mysqldump.exe`.

## Restore
```bash
php artisan mingle:restore                    # tanpa argumen: tampilkan daftar backup
# Restore membuat ulang tabel, jadi butuh hak DDL: jalankan dengan user migrasi, bukan user aplikasi.
DB_USERNAME=mingle_migrate DB_PASSWORD='...' php artisan mingle:restore mingle-20261120-020000.sql.gz
php artisan optimize:clear
```
(`mingle:backup` cukup dijalankan dengan user aplikasi biasa karena hanya membaca data.)
Urutan aman di produksi:
1. Aktifkan **mode pemeliharaan** (Superadmin, menu Konfigurasi) agar tidak ada pesanan baru masuk saat restore.
2. `php artisan mingle:backup` sekali lagi (backup kondisi sekarang, untuk berjaga-jaga).
3. Restore berkas yang dipilih. Nama berkas divalidasi ketat (tidak menerima path), dan isi diperiksa sebelum dipakai.
4. Restore file unggahan bila perlu: `unzip mingle-...-files.zip -d storage/app/private/`.
5. `php artisan optimize:clear`, cek login dan satu pesanan contoh, lalu matikan mode pemeliharaan.

## Uji restore (wajib, SRS 4.6 butir 4)
Backup yang belum pernah diuji restore belum bisa dianggap backup. Lakukan di database **cadangan**, bukan produksi:
1. Buat database `mingle_uji` dan arahkan `.env` salinan (atau variabel `DB_DATABASE`) ke sana.
2. `php artisan mingle:restore NAMA-BERKAS --force`
3. Periksa: `php artisan tinker --execute="echo App\Models\Order::count().' pesanan, '.App\Models\User::count().' user';"`
4. Bandingkan jumlah dengan produksi pada saat backup dibuat. Catat tanggal dan hasilnya (bukti untuk dosen).
Ulangi tiap kuartal dan setiap kali versi MySQL berubah.

## Target pemulihan (usulan, sesuaikan)
- RPO (kehilangan data maksimum): 24 jam (backup harian). Turunkan dengan menjalankan `mingle:backup` lebih sering.
- RTO (waktu pulih): di bawah 1 jam untuk database sampai 1 GB.

## Cadangan manual tanpa artisan
```bash
mysqldump --single-transaction --no-tablespaces -u mingle_app -p mingle | gzip > mingle-$(date +%F).sql.gz
gunzip -c mingle-2026-11-20.sql.gz | mysql -u mingle_migrate -p mingle
```
