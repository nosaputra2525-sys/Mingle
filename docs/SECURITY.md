# Keamanan MINGLE

Ringkasan kontrol, bukti pengujiannya, risiko yang masih tersisa, dan daftar uji manual. Tidak ada sistem yang bisa dijamin 100% aman;
tujuannya adalah menutup celah yang paling sering dieksploitasi dan membuktikannya dengan pengujian yang berjalan ulang setiap kali kode berubah.

## 1. Ancaman, kontrol, dan bukti
| Ancaman | Kontrol di MINGLE | Bukti (otomatis) |
|---|---|---|
| **SQL injection** | Eloquent dengan parameter binding; tidak ada SQL mentah yang dinamis; wildcard `%` `_` pada pencarian di-escape; filter divalidasi dari daftar tetap | `SecurityRegressionTest::sql_mentah_hanya_berupa_literal_tetap...` memindai seluruh `app/`; `CustomerSiteTest::input_pencarian_berbahaya...`; `CommissionAndOrderTest::input_berbahaya_disimpan_apa_adanya...` |
| **XSS** | Semua keluaran di-escape Blade; dilarang `{!! !!}`; CSP produksi melarang style/skrip inline dan `eval` | `SecurityRegressionTest::view_tanpa_output_mentah...`, `header_produksi_memuat_csp_ketat_dan_hsts`, `AdminAreaTest::konten_landing...dengan_escape` |
| **CSRF** | Seluruh rute pengubah data berada di grup `web` (token CSRF) dan cookie SameSite=Lax | `semua_rute_pengubah_data_berada_di_grup_web...`, `permintaan_tanpa_token_csrf_ditolak_419...` |
| **Penyadapan (sniffing)** | HTTPS wajib di produksi, HSTS, cookie `Secure` + `HttpOnly`, sesi terenkripsi di database | `header_produksi_memuat_csp_ketat_dan_hsts`; sertifikat dipasang saat deploy (DEPLOYMENT.md) |
| **Unggahan berbahaya (virus/webshell)** | Jenis file dari isi, hanya JPG/PNG/WebP, maks 2 MB dan 20 juta piksel, **di-encode ulang** (kode tersisip dan metadata hilang), nama acak, disimpan di luar folder publik, disajikan dengan `nosniff` dan CSP sandbox | `UploadAndMediaTest` (13 skenario: skrip PHP menyamar, SVG, polyglot, chunk PNG berisi payload, bom resolusi, nama berkas aneh) |
| **Injeksi kode/perintah** | Tidak ada `eval/exec/system/unserialize`; satu-satunya proses eksternal (`mysqldump`) memakai argumen array tanpa shell dan password lewat env | `tidak_ada_fungsi_eksekusi_kode...`, `pemanggilan_proses_hanya_di_layanan_backup_dan_tanpa_shell`, `perintah_mysqldump_tanpa_shell...` |
| **Brute force login** | 5 percobaan/menit per email+IP+portal, 20/jam per email dari semua IP, pesan galat seragam, waktu respons disamakan | `percobaan_login_dibatasi_lima_kali`, `serangan_terdistribusi_ke_satu_email...` |
| **Menebak kode pesanan** | Kode acak (~887 juta kombinasi) + 5 gagal = kunci 30 detik, berlaku juga untuk akses lewat URL langsung | `tebakan_kode_lewat_form_maupun_url_langsung_dibatasi` |
| **Akses tak sah / IDOR** | Peran dicek di server; milik provider lain selalu 404 (kepemilikan dicek sebelum validasi); Admin dan Superadmin terpisah | `provider_tidak_bisa_menyentuh_pesanan_jasa_dan_portofolio_provider_lain`, `admin_dan_superadmin_saling_terpisah`, `area_admin_tertutup_untuk_role_lain` |
| **Eskalasi hak (mass assignment)** | Kolom sensitif tidak mass-assignable; pendaftaran selalu role customer; role provider hanya lewat onboarding | `tidak_ada_guarded_kosong_dan_kolom_sensitif...`, `pendaftaran_selalu_membuat_customer_walau_role_dikirim_paksa` |
| **Manipulasi harga/pembayaran** | Harga snapshot dari database; pembayaran hanya diverifikasi Admin; tidak bisa dibayar dua kali; referensi unik; komisi dari harga tersimpan | `harga_status_dan_provider_tidak_bisa_dipalsukan...`, `pembayaran_tidak_bisa_dicatat_dua_kali`, `komisi_memakai_harga_snapshot...` |
| **Kebocoran data** | Halaman pelacakan tanpa kontak/email; kontak hanya untuk provider pemilik; NIM dan kontak provider tidak publik; IP pelapor hanya hash; password tidak masuk audit | `lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak`, `halaman_profil_dan_halaman_jasa_publik_tidak_membocorkan_nim...` |
| **Ekspor CSV berbahaya** | Sel berawalan `= + - @` diberi tanda petik | `unduh_csv_benar_dan_aman_dari_injeksi_rumus`, `unduh_csv_laporan_aman_dari_injeksi_rumus` |
| **Kehilangan satu-satunya admin** | Sistem menolak menonaktifkan/menurunkan Admin atau Superadmin aktif terakhir | `satu_satunya_admin_aktif_tidak_bisa_dinonaktifkan_atau_diturunkan` |
| **Data hilang** | FK `restrict` pada data bertransaksi, soft delete, backup harian | `data_dengan_transaksi_tidak_bisa_dihapus_permanen`, `BackupRestoreTest` |
| **Cache halaman sensitif** | Halaman login-only `Cache-Control: no-store` | `halaman_yang_login_tidak_di_cache...` |
| **Dependensi rentan** | `npm audit --omit=dev`: 0 kerentanan saat dokumen ini dibuat. Jalankan `composer audit` di laptop kamu (tidak bisa dijalankan dari lingkungan pengembangan kami) | manual |

## 2. Risiko yang MASIH ada (jujur)
1. **Tanpa 2FA** untuk Admin/Superadmin. Akun Admin yang password-nya bocor memegang seluruh operasi bisnis. Mitigasi sementara: password minimal 12 karakter, portal admin tidak ditautkan dari halaman publik, pembatasan login. Rekomendasi: tambahkan 2FA (TOTP) di fase berikutnya.
2. **Pemulihan password lewat email.** Siapa pun yang menguasai email provider/admin menguasai akunnya. Gunakan email yang aman dan SPF/DKIM yang benar.
3. **Pembayaran manual** bergantung pada ketelitian Admin mencocokkan mutasi rekening. Sistem mencegah dobel catat tetapi tidak bisa memverifikasi transfer secara otomatis.
4. **Tidak ada pemindai malware** pada unggahan. Re-encode gambar menetralkan kode tersisip dan hanya gambar yang diterima, tetapi bila ingin lapisan tambahan pasang ClamAV di server.
5. **Tidak ada WAF/perlindungan DDoS.** Pakai Cloudflare atau sejenisnya bila situs mulai dikenal; atur `TRUSTED_PROXIES` agar IP asli terbaca.
6. **Pemantauan**: audit log ada, tetapi belum ada peringatan otomatis (misalnya email saat banyak login gagal). Pantau `storage/logs` dan Ikhtisar Sistem.
7. **Penonaktifan akun** berlaku pada permintaan berikutnya, bukan seketika memutus sesi yang sedang berjalan di perangkat lain; akun langsung dikeluarkan saat membuka halaman terlindungi berikutnya.
8. Efek visual "liquid glass" memakai `backdrop-filter` dan filter SVG; keduanya hanya tampilan dan tidak memengaruhi keamanan, namun hormati `prefers-reduced-motion` dan `prefers-reduced-transparency` untuk aksesibilitas.

## 3. Uji manual sebelum peluncuran
Lakukan hanya pada sistem milik sendiri (lokal atau staging), tidak pernah pada situs orang lain.
- [ ] `php artisan test` hijau, `php artisan mingle:cek-keamanan --strict` hijau di server produksi.
- [ ] `composer audit` dan `npm audit --omit=dev` tanpa temuan tinggi/kritis.
- [ ] **OWASP ZAP baseline** terhadap staging: `docker run --rm -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t https://staging.domainmu.id`. Telaah semua temuan Medium ke atas.
- [ ] https://securityheaders.com dan https://www.ssllabs.com/ssltest/ bernilai A.
- [ ] Coba payload XSS (`<script>alert(1)</script>`, `"><img src=x onerror=alert(1)>`) di setiap kolom teks: nama, detail pekerjaan, judul jasa, ulasan, komplain, laporan, landing page. Hasilnya harus tampil sebagai teks.
- [ ] Coba `' OR 1=1 --` di pencarian, filter, kode pelacakan, dan field login. Tidak boleh ada galat 500.
- [ ] Ubah angka ID di URL `/provider/jasa/{id}/ubah`, `/provider/pesanan/{kode}`, `/media/{id}` dengan akun lain: harus 404.
- [ ] Buka `/admin`, `/sistem`, `/audit-log` sebagai customer dan provider: harus 403.
- [ ] Kirim form tanpa token CSRF memakai `curl -X POST`: harus 419.
- [ ] Unggah `shell.php`, `x.svg`, file `.jpg` berisi teks, dan gambar 30000x30000: semuanya harus ditolak.
- [ ] Setelah logout, tekan tombol Back: halaman terlindungi tidak boleh tampil dari cache.
- [ ] Uji di HP (`npm run hp`): beranda, katalog, form pesan, kode pesanan, login tiap role, unggah foto. Putar layar, uji mode gelap, dan uji dengan "kurangi gerakan" aktif.
- [ ] Uji restore backup di database cadangan (BACKUP-RESTORE.md).
