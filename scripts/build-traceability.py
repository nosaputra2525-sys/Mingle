#!/usr/bin/env python3
"""Membuat docs/TRACEABILITY.md dan MEMVERIFIKASI bahwa setiap test yang dirujuk benar-benar ada (SRS 15 dan 25)."""
import glob, re, sys, os

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
tests = {}
for f in glob.glob(f'{root}/tests/Feature/*.php'):
    cls = os.path.basename(f)[:-4]
    for m in re.findall(r'public function (test_[a-z0-9_]+)', open(f).read()):
        tests[m[5:]] = cls

def T(*names):
    out = []
    for n in names:
        if n not in tests:
            sys.exit(f'GAGAL: test tidak ada: {n}')
        out.append(f'`{tests[n]}::{n}`')
    return '<br>'.join(out)

FR = [
 ('FR-01', 'Katalog jasa', '`GET /katalog`, `CatalogController`, `Service::published()`', T('beranda_hanya_menampilkan_jasa_terbit','katalog_menyembunyikan_jasa_provider_nonaktif')),
 ('FR-02', 'Pencarian dan filter', '`CatalogController::index`', T('katalog_mencari_memfilter_dan_mengurutkan','filter_rating_memakai_ulasan_nyata','katalog_dipaginasi_sembilan_per_halaman')),
 ('FR-03', 'Detail jasa', '`GET /jasa/{slug}`', T('detail_jasa_terbit_tampil_dan_yang_belum_terbit_404','gambar_tampil_di_halaman_jasa_publik')),
 ('FR-04', 'Order tanpa akun', '`OrderController`, `OrderService::create`', T('tamu_memesan_tanpa_login_dan_mendapat_kode','validasi_input_pesanan','pesanan_ditolak_bila_data_salah_honeypot_terisi_atau_jasa_tidak_tersedia')),
 ('FR-05', 'Kode pesanan unik', '`OrderCodeGenerator`', T('kode_pesanan_acak_dan_berformat_benar')),
 ('FR-06', 'Pembayaran', '`PaymentService::claim/verify`', T('customer_mengonfirmasi_transfer','antrean_pembayaran_verifikasi_lunas_dan_komisi')),
 ('FR-07', 'Tracking pesanan', '`TrackingController`, `OrderTrackingService`', T('lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak')),
 ('FR-08', 'Review dan rating', '`ReviewService`', T('review_hanya_setelah_selesai_dan_satu_per_pesanan','ulasan_hanya_setelah_selesai_dan_sekali_saja','rating_harus_satu_sampai_lima')),
 ('FR-09', 'Aktivasi akun provider', '`ProviderAdminService`', T('calon_provider_dicatat_nonaktif_dan_tidak_bisa_login','akun_nonaktif_dan_provider_belum_terverifikasi_ditolak')),
 ('FR-10', 'Login dan logout', '`LoginController`, `LoginRequest`, `EnsureRole`', T('customer_bisa_masuk_lewat_portal_customer','provider_masuk_lewat_portal_provider_saja','percobaan_login_dibatasi_lima_kali','logout_kembali_ke_pintu_masuk_role_masing_masing','akun_yang_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan')),
 ('FR-11', 'Pemulihan password', '`PasswordResetController`', T('reset_password_dengan_token_valid_mengganti_password','lupa_password_tidak_membocorkan_keberadaan_email','reset_password_dengan_token_salah_ditolak')),
 ('FR-12', 'Profil provider', '`ProviderProfileService`', T('profil_diperbarui_dan_keahlian_dirapikan','tipe_dan_status_verifikasi_tidak_bisa_diubah_lewat_profil','foto_profil_diganti_dan_file_lama_dihapus')),
 ('FR-13', 'Portofolio', '`PortfolioService`, `ImageUploadService`', T('gambar_sah_tersimpan_di_disk_privat_dengan_nama_acak_dan_tercatat','urutan_portofolio_bisa_digeser_dan_item_diarsipkan','batas_jumlah_portofolio_aktif')),
 ('FR-14', 'Kelola jasa', '`ServiceModerationService` (sisi provider)', T('mengajukan_jasa_baru_masuk_moderasi_dan_tidak_tampil_di_katalog','ubah_judul_jasa_terbit_kembali_ke_moderasi','jasa_perlu_perbaikan_bisa_diajukan_ulang','arsip_jasa_diblokir_selama_ada_pesanan_berjalan','provider_bisa_menonaktifkan_dan_mengaktifkan_jasanya_sendiri')),
 ('FR-15', 'Kelola pesanan', '`OrderStatusService`', T('alur_lengkap_provider_setelah_dibayar','alur_status_lewat_antarmuka_dan_penolakan_wajib_beralasan','pesanan_belum_dibayar_tidak_bisa_diterima')),
 ('FR-16', 'Pendapatan provider', '`Provider\\EarningsController`', T('pendapatan_menghitung_komisi_periode_dan_mengabaikan_komisi_void')),
 ('FR-17', 'Laporan provider', '`EarningsController`, `Csv`', T('unduh_csv_benar_dan_aman_dari_injeksi_rumus','dashboard_menghitung_pesanan_pendapatan_dan_rating_dengan_benar')),
 ('FR-18', 'Login Admin', '`/admin/masuk`', T('admin_dan_superadmin_masuk_lewat_portal_admin_saja')),
 ('FR-19', 'Validasi provider', '`Admin\\ProviderController`', T('menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password','menolak_provider_wajib_beralasan_dan_akun_tetap_nonaktif','hanya_admin_yang_bisa_memvalidasi_provider')),
 ('FR-20', 'Aktivasi dan penonaktifan provider', '`AccountService`', T('menonaktifkan_provider_menyembunyikan_jasanya_dan_hanya_untuk_yang_terverifikasi','satu_satunya_admin_aktif_tidak_bisa_dinonaktifkan_atau_diturunkan','admin_mengelola_akun_customer_provider_tetapi_tidak_admin_lain')),
 ('FR-21', 'Moderasi jasa', '`ServiceModerationService`, `PolicyScreen`', T('admin_menyetujui_dan_jasa_tampil','moderasi_lewat_antarmuka_dengan_peringatan_kebijakan','alasan_wajib_untuk_tolak_perbaikan_dan_nonaktifkan','kata_kunci_kebijakan_butuh_konfirmasi_admin')),
 ('FR-22', 'Monitoring order', '`Admin\\OrderController`', T('pencarian_pesanan_memfilter_dan_mengescape_wildcard','admin_membatalkan_pesanan_dengan_alasan')),
 ('FR-23', 'Pengelolaan pembayaran', '`Admin\\PaymentController`, `PaymentService`', T('pembayaran_tidak_bisa_dicatat_dua_kali','metode_tidak_dikenal_dan_referensi_ganda_ditolak','transfer_belum_ditemukan_terlihat_oleh_customer','hanya_admin_aktif_yang_boleh_memverifikasi')),
 ('FR-24', 'Komisi 3%', '`CommissionCalculator`', T('komisi_tiga_persen_sesuai_contoh_srs','komisi_memakai_harga_snapshot_walau_harga_jasa_berubah','verifikasi_membuat_lunas_dan_komisi_tiga_persen_dari_harga_pesanan','komisi_ditambah_pendapatan_provider_selalu_sama_dengan_harga')),
 ('FR-25', 'Komplain', '`ComplaintService`', T('customer_mengajukan_komplain_dan_admin_menanganinya')),
 ('FR-26 / FR-34', 'Kategori dinamis', '`CategoryService`', T('kategori_dibuat_diubah_dan_slug_unik_dan_stabil','kategori_nonaktif_menyembunyikan_jasa_dan_hilang_dari_beranda')),
 ('FR-27', 'Konten landing page', '`SiteContentService`', T('konten_landing_diubah_dan_langsung_tampil_dengan_escape','landing_menolak_tautan_dan_akun_sosial_tidak_valid')),
 ('FR-28', 'Laporan Admin', '`ReportingService`', T('komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas','unduh_csv_laporan_aman_dari_injeksi_rumus')),
 ('FR-29', 'Pengelolaan role', '`AccountService::changeRole`', T('superadmin_mengubah_role_customer_dan_admin_dan_tercatat','role_provider_tidak_bisa_diberikan_atau_dicabut_lewat_perubahan_role','tidak_bisa_mengubah_role_sendiri_atau_menurunkan_superadmin_terakhir')),
 ('FR-30', 'Konfigurasi sistem', '`SystemService::setMaintenance`', T('mode_pemeliharaan_memblokir_pesanan_baru_dan_tampil_di_situs','pemeliharaan_juga_dijaga_di_service_walau_antarmuka_dilewati','hanya_superadmin_aktif_yang_boleh_mengubah_konfigurasi')),
 ('FR-31', 'Monitoring sistem', '`SystemService::health`', T('ikhtisar_menampilkan_kesehatan_sistem_tanpa_membocorkan_rahasia','status_backup_terakhir_di_pemeriksaan_kesehatan')),
 ('FR-32 / FR-33', 'Audit log', '`AuditLog::record`, `/audit-log`', T('audit_log_mencatat_aksi_admin_dan_tidak_bisa_diubah','audit_log_terlihat_oleh_superadmin')),
 ('FR-35', 'Pengajuan jasa berbagai jenis', '`ServiceModerationService::rules`', T('validasi_pengajuan','jasa_baru_pending_dan_tidak_tampil_di_katalog')),
 ('FR-36 (ganda di SRS)', 'Moderasi dan persetujuan jasa', 'sama dengan FR-21', T('admin_menyetujui_dan_jasa_tampil','jasa_ditolak_tidak_bisa_diedit_atau_diajukan_ulang')),
 ('FR-37', 'Pelaporan layanan', '`ServiceReportService`', T('laporan_layanan_dari_halaman_detail','laporan_tersimpan_tanpa_ip_mentah_dan_tersembunyi_dari_serialisasi','laporan_ganda_dan_spam_dibatasi','admin_menangani_laporan_dan_menonaktifkan_jasa')),
 ('FR-38', 'Penonaktifan layanan', '`ServiceModerationService::deactivate`', T('admin_menonaktifkan_jasa_terbit_dan_provider_tidak_bisa_mengaktifkan_sendiri','nonaktifkan_dan_aktifkan_kembali_jasa_lewat_antarmuka')),
]

NFR = [
 ('NFR-01', 'Password di-hash', 'cast `hashed` (bcrypt)', T('password_tersimpan_sebagai_hash_dan_tidak_pernah_muncul_di_audit_atau_respons'), 'otomatis'),
 ('NFR-02 / BR-13', 'Data customer terlindungi', 'tampilan publik tanpa kontak; kontak hanya ke provider pemilik', T('lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak','detail_pesanan_menampilkan_kontak_customer_hanya_kepada_provider_pemilik','kode_benar_ditemukan_dan_tampilan_publik_tidak_memuat_kontak'), 'otomatis'),
 ('NFR-03', 'HTTPS di produksi', '`SecurityHeaders` (HSTS), `URL::forceScheme`', T('header_produksi_memuat_csp_ketat_dan_hsts'), 'header otomatis; sertifikat dipasang saat deploy (docs/DEPLOYMENT.md)'),
 ('NFR-04', 'Debug nonaktif di produksi', '`SystemService::health`, `mingle:cek-keamanan`', T('cek_keamanan_gagal_di_produksi_yang_salah_konfigurasi'), 'otomatis'),
 ('NFR-05', 'Validasi di server', '`FormRequest` dan `rules()` pada service', T('validasi_input_pesanan','validasi_form_jasa','validasi_pencatatan_provider'), 'otomatis'),
 ('NFR-06 (SQL Injection)', 'Binding parameter, tanpa SQL mentah dinamis', 'Eloquent; pemindai kode', T('sql_mentah_hanya_berupa_literal_tetap_tanpa_interpolasi_variabel','input_berbahaya_disimpan_apa_adanya_tanpa_merusak_query','input_pencarian_berbahaya_tidak_merusak_dan_judul_di_escape'), 'otomatis'),
 ('NFR-06 (XSS)', 'Escape Blade; tanpa `{!! !!}`, style/skrip inline', 'CSP produksi', T('view_tanpa_output_mentah_style_inline_skrip_inline_atau_event_handler','konten_landing_diubah_dan_langsung_tampil_dengan_escape'), 'otomatis'),
 ('NFR-06 (CSRF)', 'Semua rute pengubah data di grup `web`', 'token CSRF', T('semua_rute_pengubah_data_berada_di_grup_web_yang_ber_csrf','permintaan_tanpa_token_csrf_ditolak_419_dan_dengan_token_diteruskan'), 'otomatis'),
 ('NFR-06 (upload berbahaya)', 'Sniff isi, re-encode, disk privat', '`ImageUploadService`', T('skrip_php_yang_menyamar_sebagai_gambar_ditolak','svg_html_dan_pdf_ditolak','kode_yang_ditempel_di_belakang_gambar_hilang_setelah_di_encode_ulang','komentar_dan_metadata_dibuang','gambar_rusak_terlalu_besar_dan_resolusi_bom_ditolak'), 'otomatis'),
 ('NFR-06 (akses tak sah, eskalasi hak)', 'Role dicek di server; kolom sensitif tidak mass-assignable', '`EnsureRole`', T('role_tidak_bisa_membuka_area_role_lain','admin_dan_superadmin_saling_terpisah','provider_tidak_bisa_menyentuh_pesanan_jasa_dan_portofolio_provider_lain','pendaftaran_selalu_membuat_customer_walau_role_dikirim_paksa','tidak_ada_guarded_kosong_dan_kolom_sensitif_tidak_mass_assignable'), 'otomatis'),
 ('NFR-07', 'Rahasia tidak di repository', '`.env` di `.gitignore`; seeder membaca `.env`; `mingle:buat-admin` tanpa argumen password', T('buat_admin_membuat_akun_yang_bisa_login_tanpa_membocorkan_password','folder_publik_bersih_dari_berkas_sensitif'), 'otomatis + periksa `git status` sebelum push'),
 ('NFR-09', 'Kode pesanan acak', '`OrderCodeGenerator` (random_int)', T('kode_pesanan_acak_dan_berformat_benar'), 'otomatis'),
 ('NFR-10', 'Rate limiting tracking dan login', '`OrderTrackingService`, `LoginRequest`', T('tebakan_kode_lewat_form_maupun_url_langsung_dibatasi','kode_salah_atau_berformat_aneh_ditolak_dan_dibatasi','percobaan_login_dibatasi_lima_kali','serangan_terdistribusi_ke_satu_email_dari_banyak_ip_tetap_terkunci'), 'otomatis'),
 ('NFR-11', 'Data pelapor dibatasi', 'hash IP, `reporter_hash` tersembunyi', T('laporan_tersimpan_tanpa_ip_mentah_dan_tersembunyi_dari_serialisasi','hanya_admin_yang_boleh_menangani_laporan'), 'otomatis'),
 ('NFR-12', 'Halaman utama dimuat <= 3 detik', 'cegah N+1; `php artisan optimize`', T('jumlah_query_katalog_tidak_bertambah_seiring_jumlah_jasa','jumlah_query_daftar_pesanan_provider_dan_admin_tidak_bertambah'), 'SEBAGIAN: waktu muat diukur manual (docs/DEPLOYMENT.md bagian Uji beban)'),
 ('NFR-13', '100 pengguna bersamaan', '-', '-', 'MANUAL: uji beban k6 di server nyata (docs/DEPLOYMENT.md)'),
 ('NFR-14', 'Gambar dioptimalkan', '`ImageUploadService` (maks 1600 px, re-encode)', T('gambar_besar_diperkecil_ke_1600_piksel'), 'otomatis'),
 ('NFR-15', 'Pagination', '`paginate()` di semua daftar panjang', T('katalog_dipaginasi_sembilan_per_halaman'), 'otomatis'),
 ('NFR-17', 'Pesan tanpa login', '-', T('tamu_memesan_tanpa_login_dan_mendapat_kode'), 'otomatis'),
 ('NFR-19', 'Responsif laptop dan HP', 'Tailwind, viewport-fit, target sentuh 44px', '-', 'MANUAL: uji di HP lewat `npm run hp` (daftar periksa di docs/SECURITY.md bagian Uji manual)'),
 ('NFR-21..26', 'Pemeliharaan kode, migration, dokumentasi', 'konvensi Laravel; 15 migration; `docs/`', T('the_application_returns_a_successful_response'), 'setiap test memakai `migrate` dari nol, jadi migration teruji'),
 ('4.6 Backup', 'Backup berkala, restore, dokumentasi, uji restore', '`BackupService`, `mingle:backup`, `mingle:restore`, jadwal harian', T('backup_lalu_restore_mengembalikan_data','restore_menolak_nama_berkas_berbahaya_atau_tidak_ada','perintah_mysqldump_tanpa_shell_dan_password_lewat_lingkungan','backup_lama_dipangkas_dan_daftar_tampil'), 'otomatis (SQLite); MySQL: jalankan uji restore manual (docs/BACKUP-RESTORE.md)'),
]

BR = [
 ('BR-01', 'Customer tanpa akun', T('tamu_memesan_tanpa_login_dan_mendapat_kode')),
 ('BR-02 / BR-04', 'Provider lewat onboarding, hanya yang diaktifkan Admin', T('calon_provider_dicatat_nonaktif_dan_tidak_bisa_login','menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password')),
 ('BR-03', 'Provider mahasiswa dan non-mahasiswa', T('provider_non_mahasiswa_dicatat_tanpa_data_akademik')),
 ('BR-05 / BR-17', 'Jasa disetujui Admin sebelum tampil', T('jasa_baru_pending_dan_tidak_tampil_di_katalog','status_tidak_bisa_dipalsukan_saat_pengajuan')),
 ('BR-06', 'Harga order adalah snapshot', T('perubahan_harga_jasa_tidak_mengubah_pesanan_lama','harga_status_dan_provider_tidak_bisa_dipalsukan_lewat_input')),
 ('BR-07', 'Order code unik', T('kode_pesanan_acak_dan_berformat_benar')),
 ('BR-08', 'Alur status order', T('loncatan_status_dan_perubahan_status_akhir_ditolak','alur_lengkap_provider_setelah_dibayar','provider_tidak_boleh_membatalkan_tetapi_admin_boleh')),
 ('BR-09', 'Review setelah selesai, satu per order', T('review_hanya_setelah_selesai_dan_satu_per_pesanan')),
 ('BR-10', 'Komisi 3%, provider 97%', T('komisi_tiga_persen_sesuai_contoh_srs')),
 ('BR-11', 'Payment tercatat dan terhubung ke order', T('verifikasi_membuat_lunas_dan_komisi_tiga_persen_dari_harga_pesanan')),
 ('BR-12', 'Data order/payment untuk laporan', T('komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas')),
 ('BR-14', 'Data sensitif provider tidak publik', T('halaman_profil_dan_halaman_jasa_publik_tidak_membocorkan_nim_dan_kontak')),
 ('BR-15', 'Data bertransaksi tidak dihapus sembarangan', T('data_dengan_transaksi_tidak_bisa_dihapus_permanen','arsip_diblokir_selama_ada_pesanan_berjalan')),
 ('BR-16 / BR-20', 'Layanan fleksibel, kategori dinamis', T('kategori_dibuat_diubah_dan_slug_unik_dan_stabil','validasi_pengajuan')),
 ('BR-18', 'Layanan terlarang ditahan', T('kata_kunci_kebijakan_butuh_konfirmasi_admin')),
 ('BR-19', 'Evaluasi ulang layanan terbit', T('admin_menangani_laporan_dan_menonaktifkan_jasa','laporan_ditindak_dan_jasa_dinonaktifkan_lewat_antarmuka')),
]

AC = [
 (1,'Customer memakai marketplace tanpa akun','✓',T('tamu_memesan_tanpa_login_dan_mendapat_kode')),
 (2,'Customer melihat katalog','✓',T('beranda_hanya_menampilkan_jasa_terbit')),
 (3,'Customer mencari dan memfilter','✓',T('katalog_mencari_memfilter_dan_mengurutkan')),
 (4,'Detail jasa dan provider','✓',T('detail_jasa_terbit_tampil_dan_yang_belum_terbit_404')),
 (5,'Order tanpa login','✓',T('tamu_memesan_tanpa_login_dan_mendapat_kode')),
 (6,'Order code unik','✓',T('kode_pesanan_acak_dan_berformat_benar')),
 (7,'Lacak dengan kode','✓',T('lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak')),
 (8,'Provider masuk setelah akun aktif','✓',T('akun_nonaktif_dan_provider_belum_terverifikasi_ditolak')),
 (9,'Provider mahasiswa dapat memakai sistem','✓',T('alur_lengkap_provider_setelah_dibayar')),
 (10,'Struktur mendukung non-mahasiswa','✓',T('provider_non_mahasiswa_dicatat_tanpa_data_akademik')),
 (11,'Jasa digital maupun non-digital','◐ kategori dinamis teruji; contoh non-digital ada di seeder',T('kategori_dibuat_diubah_dan_slug_unik_dan_stabil')),
 (12,'Kategori dikelola Admin','✓',T('kategori_nonaktif_menyembunyikan_jasa_dan_hilang_dari_beranda')),
 (13,'Jasa tidak tampil sebelum approval','✓',T('jasa_baru_pending_dan_tidak_tampil_di_katalog')),
 (14,'Admin menolak atau minta perbaikan','✓',T('alasan_wajib_untuk_tolak_perbaikan_dan_nonaktifkan','perbaikan_lalu_ajukan_ulang_lalu_disetujui')),
 (15,'Provider melihat status moderasi','✓',T('jasa_yang_dinonaktifkan_admin_tidak_punya_tombol_aktifkan_dan_catatan_tampil','jasa_perlu_perbaikan_bisa_diajukan_ulang')),
 (16,'Admin menonaktifkan jasa melanggar','✓',T('nonaktifkan_dan_aktifkan_kembali_jasa_lewat_antarmuka')),
 (17,'Customer melaporkan layanan','✓',T('laporan_layanan_dari_halaman_detail')),
 (18,'Admin menangani laporan layanan','✓',T('laporan_ditindak_dan_jasa_dinonaktifkan_lewat_antarmuka')),
 (19,'Provider menerima dan mengelola order','✓',T('alur_status_lewat_antarmuka_dan_penolakan_wajib_beralasan')),
 (20,'Payment tercatat dan terhubung ke order','✓',T('antrean_pembayaran_verifikasi_lunas_dan_komisi')),
 (21,'Komisi 3%','✓',T('komisi_tiga_persen_sesuai_contoh_srs')),
 (22,'Provider melihat pendapatan','✓',T('pendapatan_menghitung_komisi_periode_dan_mengabaikan_komisi_void')),
 (23,'Admin melihat laporan transaksi','✓',T('komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas')),
 (24,'Admin melihat laporan komisi','✓',T('komisi_laporan_dan_dashboard_menghitung_hanya_transaksi_lunas','unduh_csv_laporan_aman_dari_injeksi_rumus')),
 (25,'Admin memvalidasi provider','✓',T('menyetujui_provider_mengaktifkan_akun_dan_mengirim_tautan_password')),
 (26,'Admin menangani komplain','✓',T('customer_mengajukan_komplain_dan_admin_menanganinya')),
 (27,'Superadmin menjalankan fungsi sesuai hak akses','✓',T('superadmin_mengubah_role_customer_dan_admin_dan_tercatat','mode_pemeliharaan_memblokir_pesanan_baru_dan_tampil_di_situs')),
 (28,'Unauthorized tidak bisa mengakses endpoint role lain','✓',T('role_tidak_bisa_membuka_area_role_lain','admin_dan_superadmin_saling_terpisah','area_admin_tertutup_untuk_role_lain','area_provider_tertutup_untuk_tamu_customer_dan_admin')),
 (29,'Upload tidak menerima file berbahaya','✓',T('skrip_php_yang_menyamar_sebagai_gambar_ditolak','kode_yang_ditempel_di_belakang_gambar_hilang_setelah_di_encode_ulang')),
 (30,'Password tidak plaintext','✓',T('password_tersimpan_sebagai_hash_dan_tidak_pernah_muncul_di_audit_atau_respons')),
 (31,'Order code memiliki rate limit','✓',T('tebakan_kode_lewat_form_maupun_url_langsung_dibatasi')),
 (32,'Audit log mencatat aktivitas penting','✓',T('audit_log_mencatat_aksi_admin_dan_tidak_bisa_diubah')),
 (33,'Database menjaga integritas relasi','✓',T('data_dengan_transaksi_tidak_bisa_dihapus_permanen')),
 (34,'Website responsif laptop dan smartphone','☐ MANUAL: uji di perangkat sungguhan (`npm run hp`)','-'),
 (35,'Backup dan restore dapat dilakukan','✓ SQLite otomatis; ☐ uji restore MySQL manual',T('backup_lalu_restore_mengembalikan_data')),
 (36,'Dokumentasi deployment tersedia','✓ `docs/DEPLOYMENT.md`, `docs/BACKUP-RESTORE.md`, `docs/SECURITY.md`','-'),
]

out = ['# Traceability Matrix MINGLE', '',
 'Dibuat otomatis oleh `python3 scripts/build-traceability.py`. Skrip **gagal** bila ada test yang dirujuk tetapi tidak ada, sehingga dokumen ini tidak bisa berisi klaim kosong.',
 f'Jumlah test otomatis saat dokumen dibuat: **{len(tests)}** (jalankan `php artisan test` untuk hasil terbaru).', '',
 'Catatan SRS: FR-36 sampai FR-38 muncul dua kali (bagian 3.3 dan 3.6), dan matriks awal (bagian 25) memetakan "Validasi Provider" ke FR-20 padahal teksnya FR-19. Dokumen ini memakai penomoran yang benar; usulan perbaikan ada di `docs/SRS-REVISI.md`.', '',
 '## 1. Kebutuhan fungsional (SRS bagian 3)', '', '| ID | Kebutuhan | Implementasi | Pengujian otomatis |', '|---|---|---|---|']
out += [f'| {a} | {b} | {c} | {d} |' for a,b,c,d in FR]
out += ['', '## 2. Kebutuhan nonfungsional (SRS bagian 4)', '', '| ID | Kebutuhan | Implementasi | Pengujian otomatis | Status |', '|---|---|---|---|---|']
out += [f'| {a} | {b} | {c} | {d} | {e} |' for a,b,c,d,e in NFR]
out += ['', '## 3. Aturan bisnis (SRS bagian 5)', '', '| ID | Aturan | Pengujian otomatis |', '|---|---|---|']
out += [f'| {a} | {b} | {c} |' for a,b,c in BR]
out += ['', '## 4. Kriteria penerimaan (SRS bagian 16)', '', '| No | Kriteria | Status | Pengujian otomatis |', '|---|---|---|---|']
out += [f'| {a} | {b} | {c} | {d} |' for a,b,c,d in AC]
auto = sum(1 for a in AC if a[2].startswith('✓'))
out += ['', f'**Ringkasan:** {auto} dari 36 kriteria penerimaan terbukti otomatis; sisanya (responsif di perangkat, uji restore MySQL, uji beban) memerlukan pemeriksaan manual yang langkahnya ada di dokumen terkait.', '']
open(f'{root}/docs/TRACEABILITY.md', 'w').write('\n'.join(out))
print('OK', len(tests), 'test dipetakan;', auto, '/ 36 kriteria otomatis')
