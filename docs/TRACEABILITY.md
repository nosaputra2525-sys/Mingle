# Traceability Matrix MINGLE

Dibuat otomatis oleh `python3 scripts/build-traceability.py`. Skrip **gagal** bila ada test yang dirujuk tetapi tidak ada, sehingga dokumen ini tidak bisa berisi klaim kosong.
Jumlah test otomatis saat dokumen dibuat: **195** (jalankan `php artisan test` untuk hasil terbaru).

Catatan SRS: FR-36 sampai FR-38 muncul dua kali (bagian 3.3 dan 3.6), dan matriks awal (bagian 25) memetakan "Validasi Provider" ke FR-20 padahal teksnya FR-19. Dokumen ini memakai penomoran yang benar; usulan perbaikan ada di `docs/SRS-REVISI.md`.

## 1. Kebutuhan fungsional (SRS bagian 3)

| ID | Kebutuhan | Implementasi | Pengujian otomatis |
|---|---|---|---|
| FR-01 | Katalog jasa | `GET /katalog`, `CatalogController`, `Service::published()` | `CustomerSiteTest::beranda_hanya_menampilkan_jasa_terbit`<br>`CustomerSiteTest::katalog_menyembunyikan_jasa_provider_nonaktif` |
| FR-02 | Pencarian dan filter | `CatalogController::index` | `CustomerSiteTest::katalog_mencari_memfilter_dan_mengurutkan`<br>`CustomerSiteTest::filter_rating_memakai_ulasan_nyata`<br>`CustomerSiteTest::katalog_dipaginasi_sembilan_per_halaman` |
| FR-03 | Detail jasa | `GET /jasa/{slug}` | `CustomerSiteTest::detail_jasa_terbit_tampil_dan_yang_belum_terbit_404`<br>`UploadAndMediaTest::gambar_tampil_di_halaman_jasa_publik` |
| FR-04 | Order tanpa akun | `OrderController`, `OrderService::create` | `CustomerSiteTest::tamu_memesan_tanpa_login_dan_mendapat_kode`<br>`CommissionAndOrderTest::validasi_input_pesanan`<br>`CustomerSiteTest::pesanan_ditolak_bila_data_salah_honeypot_terisi_atau_jasa_tidak_tersedia` |
| FR-05 | Kode pesanan unik | `OrderCodeGenerator` | `CommissionAndOrderTest::kode_pesanan_acak_dan_berformat_benar` |
| FR-06 | Pembayaran | `PaymentService::claim/verify` | `CustomerSiteTest::customer_mengonfirmasi_transfer`<br>`AdminAreaTest::antrean_pembayaran_verifikasi_lunas_dan_komisi` |
| FR-07 | Tracking pesanan | `TrackingController`, `OrderTrackingService` | `CustomerSiteTest::lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak` |
| FR-08 | Review dan rating | `ReviewService` | `ReviewReportTrackingTest::review_hanya_setelah_selesai_dan_satu_per_pesanan`<br>`CustomerSiteTest::ulasan_hanya_setelah_selesai_dan_sekali_saja`<br>`ReviewReportTrackingTest::rating_harus_satu_sampai_lima` |
| FR-09 | Aktivasi akun provider | `ProviderAdminService` | `AdminAreaTest::calon_provider_dicatat_nonaktif_dan_tidak_bisa_login`<br>`AuthPortalTest::akun_nonaktif_dan_provider_belum_terverifikasi_ditolak` |
| FR-10 | Login dan logout | `LoginController`, `LoginRequest`, `EnsureRole` | `AuthPortalTest::customer_bisa_masuk_lewat_portal_customer`<br>`AuthPortalTest::provider_masuk_lewat_portal_provider_saja`<br>`AuthPortalTest::percobaan_login_dibatasi_lima_kali`<br>`AuthPortalTest::logout_kembali_ke_pintu_masuk_role_masing_masing`<br>`AccessControlTest::akun_yang_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan` |
| FR-11 | Pemulihan password | `PasswordResetController` | `RegistrationTest::reset_password_dengan_token_valid_mengganti_password`<br>`RegistrationTest::lupa_password_tidak_membocorkan_keberadaan_email`<br>`RegistrationTest::reset_password_dengan_token_salah_ditolak` |
| FR-12 | Profil provider | `ProviderProfileService` | `ProviderAreaTest::profil_diperbarui_dan_keahlian_dirapikan`<br>`ProviderAreaTest::tipe_dan_status_verifikasi_tidak_bisa_diubah_lewat_profil`<br>`UploadAndMediaTest::foto_profil_diganti_dan_file_lama_dihapus` |
| FR-13 | Portofolio | `PortfolioService`, `ImageUploadService` | `UploadAndMediaTest::gambar_sah_tersimpan_di_disk_privat_dengan_nama_acak_dan_tercatat`<br>`UploadAndMediaTest::urutan_portofolio_bisa_digeser_dan_item_diarsipkan`<br>`UploadAndMediaTest::batas_jumlah_portofolio_aktif` |
| FR-14 | Kelola jasa | `ServiceModerationService` (sisi provider) | `ProviderAreaTest::mengajukan_jasa_baru_masuk_moderasi_dan_tidak_tampil_di_katalog`<br>`ProviderAreaTest::ubah_judul_jasa_terbit_kembali_ke_moderasi`<br>`ProviderAreaTest::jasa_perlu_perbaikan_bisa_diajukan_ulang`<br>`ProviderAreaTest::arsip_jasa_diblokir_selama_ada_pesanan_berjalan`<br>`ModerationTest::provider_bisa_menonaktifkan_dan_mengaktifkan_jasanya_sendiri` |
| FR-15 | Kelola pesanan | `OrderStatusService` | `PaymentAndStatusTest::alur_lengkap_provider_setelah_dibayar`<br>`ProviderAreaTest::alur_status_lewat_antarmuka_dan_penolakan_wajib_beralasan`<br>`PaymentAndStatusTest::pesanan_belum_dibayar_tidak_bisa_diterima` |
| FR-16 | Pendapatan provider | `Provider\EarningsController` | `ProviderAreaTest::pendapatan_menghitung_komisi_periode_dan_mengabaikan_komisi_void` |
| FR-17 | Laporan provider | `EarningsController`, `Csv` | `ProviderAreaTest::unduh_csv_benar_dan_aman_dari_injeksi_rumus`<br>`ProviderAreaTest::dashboard_menghitung_pesanan_pendapatan_dan_rating_dengan_benar` |
| FR-18 | Login Admin | `/admin/masuk` | `AuthPortalTest::admin_dan_superadmin_masuk_lewat_portal_admin_saja` |
| FR-19 | Validasi provider | `Admin\ProviderController` | `AdminAreaTest::menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password`<br>`AdminAreaTest::menolak_provider_wajib_beralasan_dan_akun_tetap_nonaktif`<br>`AdminAreaTest::hanya_admin_yang_bisa_memvalidasi_provider` |
| FR-20 | Aktivasi dan penonaktifan provider | `AccountService` | `AdminAreaTest::menonaktifkan_provider_menyembunyikan_jasanya_dan_hanya_untuk_yang_terverifikasi`<br>`SystemAreaTest::satu_satunya_admin_aktif_tidak_bisa_dinonaktifkan_atau_diturunkan`<br>`AdminAreaTest::admin_mengelola_akun_customer_provider_tetapi_tidak_admin_lain` |
| FR-21 | Moderasi jasa | `ServiceModerationService`, `PolicyScreen` | `ModerationTest::admin_menyetujui_dan_jasa_tampil`<br>`AdminAreaTest::moderasi_lewat_antarmuka_dengan_peringatan_kebijakan`<br>`ModerationTest::alasan_wajib_untuk_tolak_perbaikan_dan_nonaktifkan`<br>`ModerationTest::kata_kunci_kebijakan_butuh_konfirmasi_admin` |
| FR-22 | Monitoring order | `Admin\OrderController` | `AdminAreaTest::pencarian_pesanan_memfilter_dan_mengescape_wildcard`<br>`AdminAreaTest::admin_membatalkan_pesanan_dengan_alasan` |
| FR-23 | Pengelolaan pembayaran | `Admin\PaymentController`, `PaymentService` | `PaymentAndStatusTest::pembayaran_tidak_bisa_dicatat_dua_kali`<br>`PaymentAndStatusTest::metode_tidak_dikenal_dan_referensi_ganda_ditolak`<br>`AdminAreaTest::transfer_belum_ditemukan_terlihat_oleh_customer`<br>`PaymentAndStatusTest::hanya_admin_aktif_yang_boleh_memverifikasi` |
| FR-24 | Komisi 3% | `CommissionCalculator` | `CommissionAndOrderTest::komisi_tiga_persen_sesuai_contoh_srs`<br>`PaymentAndStatusTest::komisi_memakai_harga_snapshot_walau_harga_jasa_berubah`<br>`PaymentAndStatusTest::verifikasi_membuat_lunas_dan_komisi_tiga_persen_dari_harga_pesanan`<br>`CommissionAndOrderTest::komisi_ditambah_pendapatan_provider_selalu_sama_dengan_harga` |
| FR-25 | Komplain | `ComplaintService` | `AdminAreaTest::customer_mengajukan_komplain_dan_admin_menanganinya` |
| FR-26 / FR-34 | Kategori dinamis | `CategoryService` | `AdminAreaTest::kategori_dibuat_diubah_dan_slug_unik_dan_stabil`<br>`AdminAreaTest::kategori_nonaktif_menyembunyikan_jasa_dan_hilang_dari_beranda` |
| FR-27 | Konten landing page | `SiteContentService` | `AdminAreaTest::konten_landing_diubah_dan_langsung_tampil_dengan_escape`<br>`AdminAreaTest::landing_menolak_tautan_dan_akun_sosial_tidak_valid` |
| FR-28 | Laporan Admin | `ReportingService` | `AdminAreaTest::komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas`<br>`AdminAreaTest::unduh_csv_laporan_aman_dari_injeksi_rumus` |
| FR-29 | Pengelolaan role | `AccountService::changeRole` | `SystemAreaTest::superadmin_mengubah_role_customer_dan_admin_dan_tercatat`<br>`SystemAreaTest::role_provider_tidak_bisa_diberikan_atau_dicabut_lewat_perubahan_role`<br>`SystemAreaTest::tidak_bisa_mengubah_role_sendiri_atau_menurunkan_superadmin_terakhir` |
| FR-30 | Konfigurasi sistem | `SystemService::setMaintenance` | `SystemAreaTest::mode_pemeliharaan_memblokir_pesanan_baru_dan_tampil_di_situs`<br>`SystemAreaTest::pemeliharaan_juga_dijaga_di_service_walau_antarmuka_dilewati`<br>`SystemAreaTest::hanya_superadmin_aktif_yang_boleh_mengubah_konfigurasi` |
| FR-31 | Monitoring sistem | `SystemService::health` | `SystemAreaTest::ikhtisar_menampilkan_kesehatan_sistem_tanpa_membocorkan_rahasia`<br>`BackupRestoreTest::status_backup_terakhir_di_pemeriksaan_kesehatan` |
| FR-32 / FR-33 | Audit log | `AuditLog::record`, `/audit-log` | `AdminAreaTest::audit_log_mencatat_aksi_admin_dan_tidak_bisa_diubah`<br>`SystemAreaTest::audit_log_terlihat_oleh_superadmin` |
| FR-35 | Pengajuan jasa berbagai jenis | `ServiceModerationService::rules` | `ModerationTest::validasi_pengajuan`<br>`ModerationTest::jasa_baru_pending_dan_tidak_tampil_di_katalog` |
| FR-36 (ganda di SRS) | Moderasi dan persetujuan jasa | sama dengan FR-21 | `ModerationTest::admin_menyetujui_dan_jasa_tampil`<br>`ModerationTest::jasa_ditolak_tidak_bisa_diedit_atau_diajukan_ulang` |
| FR-37 | Pelaporan layanan | `ServiceReportService` | `CustomerSiteTest::laporan_layanan_dari_halaman_detail`<br>`ReviewReportTrackingTest::laporan_tersimpan_tanpa_ip_mentah_dan_tersembunyi_dari_serialisasi`<br>`ReviewReportTrackingTest::laporan_ganda_dan_spam_dibatasi`<br>`ReviewReportTrackingTest::admin_menangani_laporan_dan_menonaktifkan_jasa` |
| FR-38 | Penonaktifan layanan | `ServiceModerationService::deactivate` | `ModerationTest::admin_menonaktifkan_jasa_terbit_dan_provider_tidak_bisa_mengaktifkan_sendiri`<br>`AdminAreaTest::nonaktifkan_dan_aktifkan_kembali_jasa_lewat_antarmuka` |

## 2. Kebutuhan nonfungsional (SRS bagian 4)

| ID | Kebutuhan | Implementasi | Pengujian otomatis | Status |
|---|---|---|---|---|
| NFR-01 | Password di-hash | cast `hashed` (bcrypt) | `SecurityRegressionTest::password_tersimpan_sebagai_hash_dan_tidak_pernah_muncul_di_audit_atau_respons` | otomatis |
| NFR-02 / BR-13 | Data customer terlindungi | tampilan publik tanpa kontak; kontak hanya ke provider pemilik | `CustomerSiteTest::lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak`<br>`ProviderAreaTest::detail_pesanan_menampilkan_kontak_customer_hanya_kepada_provider_pemilik`<br>`ReviewReportTrackingTest::kode_benar_ditemukan_dan_tampilan_publik_tidak_memuat_kontak` | otomatis |
| NFR-03 | HTTPS di produksi | `SecurityHeaders` (HSTS), `URL::forceScheme` | `SecurityRegressionTest::header_produksi_memuat_csp_ketat_dan_hsts` | header otomatis; sertifikat dipasang saat deploy (docs/DEPLOYMENT.md) |
| NFR-04 | Debug nonaktif di produksi | `SystemService::health`, `mingle:cek-keamanan` | `OpsCommandsTest::cek_keamanan_gagal_di_produksi_yang_salah_konfigurasi` | otomatis |
| NFR-05 | Validasi di server | `FormRequest` dan `rules()` pada service | `CommissionAndOrderTest::validasi_input_pesanan`<br>`ProviderAreaTest::validasi_form_jasa`<br>`AdminAreaTest::validasi_pencatatan_provider` | otomatis |
| NFR-06 (SQL Injection) | Binding parameter, tanpa SQL mentah dinamis | Eloquent; pemindai kode | `SecurityRegressionTest::sql_mentah_hanya_berupa_literal_tetap_tanpa_interpolasi_variabel`<br>`CommissionAndOrderTest::input_berbahaya_disimpan_apa_adanya_tanpa_merusak_query`<br>`CustomerSiteTest::input_pencarian_berbahaya_tidak_merusak_dan_judul_di_escape` | otomatis |
| NFR-06 (XSS) | Escape Blade; tanpa `{!! !!}`, style/skrip inline | CSP produksi | `SecurityRegressionTest::view_tanpa_output_mentah_style_inline_skrip_inline_atau_event_handler`<br>`AdminAreaTest::konten_landing_diubah_dan_langsung_tampil_dengan_escape` | otomatis |
| NFR-06 (CSRF) | Semua rute pengubah data di grup `web` | token CSRF | `SecurityRegressionTest::semua_rute_pengubah_data_berada_di_grup_web_yang_ber_csrf`<br>`SecurityRegressionTest::permintaan_tanpa_token_csrf_ditolak_419_dan_dengan_token_diteruskan` | otomatis |
| NFR-06 (upload berbahaya) | Sniff isi, re-encode, disk privat | `ImageUploadService` | `UploadAndMediaTest::skrip_php_yang_menyamar_sebagai_gambar_ditolak`<br>`UploadAndMediaTest::svg_html_dan_pdf_ditolak`<br>`UploadAndMediaTest::kode_yang_ditempel_di_belakang_gambar_hilang_setelah_di_encode_ulang`<br>`UploadAndMediaTest::komentar_dan_metadata_dibuang`<br>`UploadAndMediaTest::gambar_rusak_terlalu_besar_dan_resolusi_bom_ditolak` | otomatis |
| NFR-06 (akses tak sah, eskalasi hak) | Role dicek di server; kolom sensitif tidak mass-assignable | `EnsureRole` | `AccessControlTest::role_tidak_bisa_membuka_area_role_lain`<br>`AccessControlTest::admin_dan_superadmin_saling_terpisah`<br>`ProviderAreaTest::provider_tidak_bisa_menyentuh_pesanan_jasa_dan_portofolio_provider_lain`<br>`RegistrationTest::pendaftaran_selalu_membuat_customer_walau_role_dikirim_paksa`<br>`SecurityRegressionTest::tidak_ada_guarded_kosong_dan_kolom_sensitif_tidak_mass_assignable` | otomatis |
| NFR-07 | Rahasia tidak di repository | `.env` di `.gitignore`; seeder membaca `.env`; `mingle:buat-admin` tanpa argumen password | `OpsCommandsTest::buat_admin_membuat_akun_yang_bisa_login_tanpa_membocorkan_password`<br>`SecurityRegressionTest::folder_publik_bersih_dari_berkas_sensitif` | otomatis + periksa `git status` sebelum push |
| NFR-09 | Kode pesanan acak | `OrderCodeGenerator` (random_int) | `CommissionAndOrderTest::kode_pesanan_acak_dan_berformat_benar` | otomatis |
| NFR-10 | Rate limiting tracking dan login | `OrderTrackingService`, `LoginRequest` | `CustomerSiteTest::tebakan_kode_lewat_form_maupun_url_langsung_dibatasi`<br>`ReviewReportTrackingTest::kode_salah_atau_berformat_aneh_ditolak_dan_dibatasi`<br>`AuthPortalTest::percobaan_login_dibatasi_lima_kali`<br>`SecurityRegressionTest::serangan_terdistribusi_ke_satu_email_dari_banyak_ip_tetap_terkunci` | otomatis |
| NFR-11 | Data pelapor dibatasi | hash IP, `reporter_hash` tersembunyi | `ReviewReportTrackingTest::laporan_tersimpan_tanpa_ip_mentah_dan_tersembunyi_dari_serialisasi`<br>`ReviewReportTrackingTest::hanya_admin_yang_boleh_menangani_laporan` | otomatis |
| NFR-12 | Halaman utama dimuat <= 3 detik | cegah N+1; `php artisan optimize` | `SecurityRegressionTest::jumlah_query_katalog_tidak_bertambah_seiring_jumlah_jasa`<br>`SecurityRegressionTest::jumlah_query_daftar_pesanan_provider_dan_admin_tidak_bertambah` | SEBAGIAN: waktu muat diukur manual (docs/DEPLOYMENT.md bagian Uji beban) |
| NFR-13 | 100 pengguna bersamaan | - | - | MANUAL: uji beban k6 di server nyata (docs/DEPLOYMENT.md) |
| NFR-14 | Gambar dioptimalkan | `ImageUploadService` (maks 1600 px, re-encode) | `UploadAndMediaTest::gambar_besar_diperkecil_ke_1600_piksel` | otomatis |
| NFR-15 | Pagination | `paginate()` di semua daftar panjang | `CustomerSiteTest::katalog_dipaginasi_sembilan_per_halaman` | otomatis |
| NFR-17 | Pesan tanpa login | - | `CustomerSiteTest::tamu_memesan_tanpa_login_dan_mendapat_kode` | otomatis |
| NFR-19 | Responsif laptop dan HP | Tailwind, viewport-fit, target sentuh 44px | - | MANUAL: uji di HP lewat `npm run hp` (daftar periksa di docs/SECURITY.md bagian Uji manual) |
| NFR-21..26 | Pemeliharaan kode, migration, dokumentasi | konvensi Laravel; 15 migration; `docs/` | `ExampleTest::the_application_returns_a_successful_response` | setiap test memakai `migrate` dari nol, jadi migration teruji |
| 4.6 Backup | Backup berkala, restore, dokumentasi, uji restore | `BackupService`, `mingle:backup`, `mingle:restore`, jadwal harian | `BackupRestoreTest::backup_lalu_restore_mengembalikan_data`<br>`BackupRestoreTest::restore_menolak_nama_berkas_berbahaya_atau_tidak_ada`<br>`BackupRestoreTest::perintah_mysqldump_tanpa_shell_dan_password_lewat_lingkungan`<br>`BackupRestoreTest::backup_lama_dipangkas_dan_daftar_tampil` | otomatis (SQLite); MySQL: jalankan uji restore manual (docs/BACKUP-RESTORE.md) |

## 3. Aturan bisnis (SRS bagian 5)

| ID | Aturan | Pengujian otomatis |
|---|---|---|
| BR-01 | Customer tanpa akun | `CustomerSiteTest::tamu_memesan_tanpa_login_dan_mendapat_kode` |
| BR-02 / BR-04 | Provider lewat onboarding, hanya yang diaktifkan Admin | `AdminAreaTest::calon_provider_dicatat_nonaktif_dan_tidak_bisa_login`<br>`AdminAreaTest::menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password` |
| BR-03 | Provider mahasiswa dan non-mahasiswa | `AdminAreaTest::provider_non_mahasiswa_dicatat_tanpa_data_akademik` |
| BR-05 / BR-17 | Jasa disetujui Admin sebelum tampil | `ModerationTest::jasa_baru_pending_dan_tidak_tampil_di_katalog`<br>`ModerationTest::status_tidak_bisa_dipalsukan_saat_pengajuan` |
| BR-06 | Harga order adalah snapshot | `CommissionAndOrderTest::perubahan_harga_jasa_tidak_mengubah_pesanan_lama`<br>`CommissionAndOrderTest::harga_status_dan_provider_tidak_bisa_dipalsukan_lewat_input` |
| BR-07 | Order code unik | `CommissionAndOrderTest::kode_pesanan_acak_dan_berformat_benar` |
| BR-08 | Alur status order | `PaymentAndStatusTest::loncatan_status_dan_perubahan_status_akhir_ditolak`<br>`PaymentAndStatusTest::alur_lengkap_provider_setelah_dibayar`<br>`PaymentAndStatusTest::provider_tidak_boleh_membatalkan_tetapi_admin_boleh` |
| BR-09 | Review setelah selesai, satu per order | `ReviewReportTrackingTest::review_hanya_setelah_selesai_dan_satu_per_pesanan` |
| BR-10 | Komisi 3%, provider 97% | `CommissionAndOrderTest::komisi_tiga_persen_sesuai_contoh_srs` |
| BR-11 | Payment tercatat dan terhubung ke order | `PaymentAndStatusTest::verifikasi_membuat_lunas_dan_komisi_tiga_persen_dari_harga_pesanan` |
| BR-12 | Data order/payment untuk laporan | `AdminAreaTest::komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas` |
| BR-14 | Data sensitif provider tidak publik | `ProviderAreaTest::halaman_profil_dan_halaman_jasa_publik_tidak_membocorkan_nim_dan_kontak` |
| BR-15 | Data bertransaksi tidak dihapus sembarangan | `SecurityRegressionTest::data_dengan_transaksi_tidak_bisa_dihapus_permanen`<br>`ModerationTest::arsip_diblokir_selama_ada_pesanan_berjalan` |
| BR-16 / BR-20 | Layanan fleksibel, kategori dinamis | `AdminAreaTest::kategori_dibuat_diubah_dan_slug_unik_dan_stabil`<br>`ModerationTest::validasi_pengajuan` |
| BR-18 | Layanan terlarang ditahan | `ModerationTest::kata_kunci_kebijakan_butuh_konfirmasi_admin` |
| BR-19 | Evaluasi ulang layanan terbit | `ReviewReportTrackingTest::admin_menangani_laporan_dan_menonaktifkan_jasa`<br>`AdminAreaTest::laporan_ditindak_dan_jasa_dinonaktifkan_lewat_antarmuka` |

## 4. Kriteria penerimaan (SRS bagian 16)

| No | Kriteria | Status | Pengujian otomatis |
|---|---|---|---|
| 1 | Customer memakai marketplace tanpa akun | ✓ | `CustomerSiteTest::tamu_memesan_tanpa_login_dan_mendapat_kode` |
| 2 | Customer melihat katalog | ✓ | `CustomerSiteTest::beranda_hanya_menampilkan_jasa_terbit` |
| 3 | Customer mencari dan memfilter | ✓ | `CustomerSiteTest::katalog_mencari_memfilter_dan_mengurutkan` |
| 4 | Detail jasa dan provider | ✓ | `CustomerSiteTest::detail_jasa_terbit_tampil_dan_yang_belum_terbit_404` |
| 5 | Order tanpa login | ✓ | `CustomerSiteTest::tamu_memesan_tanpa_login_dan_mendapat_kode` |
| 6 | Order code unik | ✓ | `CommissionAndOrderTest::kode_pesanan_acak_dan_berformat_benar` |
| 7 | Lacak dengan kode | ✓ | `CustomerSiteTest::lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak` |
| 8 | Provider masuk setelah akun aktif | ✓ | `AuthPortalTest::akun_nonaktif_dan_provider_belum_terverifikasi_ditolak` |
| 9 | Provider mahasiswa dapat memakai sistem | ✓ | `PaymentAndStatusTest::alur_lengkap_provider_setelah_dibayar` |
| 10 | Struktur mendukung non-mahasiswa | ✓ | `AdminAreaTest::provider_non_mahasiswa_dicatat_tanpa_data_akademik` |
| 11 | Jasa digital maupun non-digital | ◐ kategori dinamis teruji; contoh non-digital ada di seeder | `AdminAreaTest::kategori_dibuat_diubah_dan_slug_unik_dan_stabil` |
| 12 | Kategori dikelola Admin | ✓ | `AdminAreaTest::kategori_nonaktif_menyembunyikan_jasa_dan_hilang_dari_beranda` |
| 13 | Jasa tidak tampil sebelum approval | ✓ | `ModerationTest::jasa_baru_pending_dan_tidak_tampil_di_katalog` |
| 14 | Admin menolak atau minta perbaikan | ✓ | `ModerationTest::alasan_wajib_untuk_tolak_perbaikan_dan_nonaktifkan`<br>`ModerationTest::perbaikan_lalu_ajukan_ulang_lalu_disetujui` |
| 15 | Provider melihat status moderasi | ✓ | `ProviderAreaTest::jasa_yang_dinonaktifkan_admin_tidak_punya_tombol_aktifkan_dan_catatan_tampil`<br>`ProviderAreaTest::jasa_perlu_perbaikan_bisa_diajukan_ulang` |
| 16 | Admin menonaktifkan jasa melanggar | ✓ | `AdminAreaTest::nonaktifkan_dan_aktifkan_kembali_jasa_lewat_antarmuka` |
| 17 | Customer melaporkan layanan | ✓ | `CustomerSiteTest::laporan_layanan_dari_halaman_detail` |
| 18 | Admin menangani laporan layanan | ✓ | `AdminAreaTest::laporan_ditindak_dan_jasa_dinonaktifkan_lewat_antarmuka` |
| 19 | Provider menerima dan mengelola order | ✓ | `ProviderAreaTest::alur_status_lewat_antarmuka_dan_penolakan_wajib_beralasan` |
| 20 | Payment tercatat dan terhubung ke order | ✓ | `AdminAreaTest::antrean_pembayaran_verifikasi_lunas_dan_komisi` |
| 21 | Komisi 3% | ✓ | `CommissionAndOrderTest::komisi_tiga_persen_sesuai_contoh_srs` |
| 22 | Provider melihat pendapatan | ✓ | `ProviderAreaTest::pendapatan_menghitung_komisi_periode_dan_mengabaikan_komisi_void` |
| 23 | Admin melihat laporan transaksi | ✓ | `AdminAreaTest::komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas` |
| 24 | Admin melihat laporan komisi | ✓ | `AdminAreaTest::komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas`<br>`AdminAreaTest::unduh_csv_laporan_aman_dari_injeksi_rumus` |
| 25 | Admin memvalidasi provider | ✓ | `AdminAreaTest::menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password` |
| 26 | Admin menangani komplain | ✓ | `AdminAreaTest::customer_mengajukan_komplain_dan_admin_menanganinya` |
| 27 | Superadmin menjalankan fungsi sesuai hak akses | ✓ | `SystemAreaTest::superadmin_mengubah_role_customer_dan_admin_dan_tercatat`<br>`SystemAreaTest::mode_pemeliharaan_memblokir_pesanan_baru_dan_tampil_di_situs` |
| 28 | Unauthorized tidak bisa mengakses endpoint role lain | ✓ | `AccessControlTest::role_tidak_bisa_membuka_area_role_lain`<br>`AccessControlTest::admin_dan_superadmin_saling_terpisah`<br>`AdminAreaTest::area_admin_tertutup_untuk_role_lain`<br>`ProviderAreaTest::area_provider_tertutup_untuk_tamu_customer_dan_admin` |
| 29 | Upload tidak menerima file berbahaya | ✓ | `UploadAndMediaTest::skrip_php_yang_menyamar_sebagai_gambar_ditolak`<br>`UploadAndMediaTest::kode_yang_ditempel_di_belakang_gambar_hilang_setelah_di_encode_ulang` |
| 30 | Password tidak plaintext | ✓ | `SecurityRegressionTest::password_tersimpan_sebagai_hash_dan_tidak_pernah_muncul_di_audit_atau_respons` |
| 31 | Order code memiliki rate limit | ✓ | `CustomerSiteTest::tebakan_kode_lewat_form_maupun_url_langsung_dibatasi` |
| 32 | Audit log mencatat aktivitas penting | ✓ | `AdminAreaTest::audit_log_mencatat_aksi_admin_dan_tidak_bisa_diubah` |
| 33 | Database menjaga integritas relasi | ✓ | `SecurityRegressionTest::data_dengan_transaksi_tidak_bisa_dihapus_permanen` |
| 34 | Website responsif laptop dan smartphone | ☐ MANUAL: uji di perangkat sungguhan (`npm run hp`) | - |
| 35 | Backup dan restore dapat dilakukan | ✓ SQLite otomatis; ☐ uji restore MySQL manual | `BackupRestoreTest::backup_lalu_restore_mengembalikan_data` |
| 36 | Dokumentasi deployment tersedia | ✓ `docs/DEPLOYMENT.md`, `docs/BACKUP-RESTORE.md`, `docs/SECURITY.md` | - |

**Ringkasan:** 34 dari 36 kriteria penerimaan terbukti otomatis; sisanya (responsif di perangkat, uji restore MySQL, uji beban) memerlukan pemeriksaan manual yang langkahnya ada di dokumen terkait.
