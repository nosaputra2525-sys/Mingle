# Dokumentasi MINGLE

| Dokumen | Isi |
|---|---|
| [DEPLOYMENT.md](DEPLOYMENT.md) | Menaikkan MINGLE ke server dengan HTTPS, hak database minimal, penjadwal, uji beban |
| [BACKUP-RESTORE.md](BACKUP-RESTORE.md) | Backup harian, restore, uji restore berkala |
| [SECURITY.md](SECURITY.md) | Ancaman, kontrol, bukti pengujian, risiko tersisa, daftar uji manual |
| [TRACEABILITY.md](TRACEABILITY.md) | Pemetaan FR/NFR/BR/kriteria penerimaan ke kode dan test (dibuat otomatis) |
| [SRS-REVISI.md](SRS-REVISI.md) | Perubahan dan keputusan yang perlu dimasukkan ke SRS v2.2 |

Perintah yang berguna:
```
php artisan test                         # seluruh pengujian
php artisan mingle:cek-keamanan --strict # kesiapan konfigurasi
php artisan mingle:backup [--files]      # backup
php artisan mingle:restore [berkas]      # daftar / pulihkan
php artisan mingle:buat-admin --role=admin|superadmin
python3 scripts/build-traceability.py    # bangun ulang TRACEABILITY.md (gagal bila ada test yang dirujuk tidak ada)
npm run hp | hp:dev | hp:reset           # buka dari HP
```
