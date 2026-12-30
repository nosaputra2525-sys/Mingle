# Usulan Revisi SRS v2.1 menjadi v2.2

Selama implementasi beberapa hal ditetapkan atau berubah dari SRS v2.1. Sesuai bagian 26 (Change Management), perubahan ini perlu disepakati dan dicatat
agar SRS tetap menjadi sumber kebutuhan. Setiap butir menyebut bagian SRS yang terdampak.

## A. Keputusan yang mengubah isi SRS
| # | Perubahan | Bagian SRS terdampak |
|---|---|---|
| 1 | **Akun customer opsional.** Pesan tanpa akun tetap jalur utama (BR-01). Customer boleh mendaftar untuk riwayat pesanan; pesanan lama terhubung setelah email terverifikasi. Role baru `customer`, `orders.user_id` boleh kosong. Alasan: kebutuhan jumlah pengguna terdaftar dari dosen, tanpa mengorbankan "tanpa ribet". | 1.4.2 (hapus "Akun Customer"), 2.1, 6.1, 6.6, 19 (butir 5 naik ke MVP) |
| 2 | **Admin dan Superadmin dipisahkan tegas.** Superadmin hanya sistem: role, konfigurasi, monitoring, audit. Tidak ada akses moderasi/pembayaran. Admin tidak masuk `/sistem`. | 1.4.1.D, 2.6, 12.3, 17.2 |
| 3 | **Urutan pembayaran ditetapkan:** order dibuat, customer transfer dan konfirmasi, Admin memverifikasi, status `paid`, baru provider boleh menerima/mengerjakan. | 13.1 (poin terbuka ditutup), 9.5, 9.6 |
| 4 | **Komisi memiliki status `recorded` atau `void`.** Pesanan yang ditolak/dibatalkan setelah lunas membuat komisi `void`; pengembalian dana dilakukan manual oleh Admin (refund otomatis tetap di luar MVP). Laporan hanya menghitung `recorded`. | 6.9, 13.3, FR-24 |
| 5 | **Onboarding provider oleh Admin.** Admin mencatat calon dari Google Form; akun nonaktif dengan password acak; setelah disetujui provider menerima tautan untuk membuat password sendiri. | 2.2, FR-09, FR-19 |
| 6 | **Komplain dibuat customer** dari halaman pesanannya (kode pesanan sebagai bukti akses); satu komplain terbuka per pesanan. | 6.11, FR-25 |
| 7 | **Mode pemeliharaan** (FR-30) ditetapkan: memblokir pesanan baru, bagian lain tetap hidup. | FR-30 |
| 8 | **Batas laju dikonkretkan:** pelacakan 5 gagal lalu kunci 30 detik; login 5/menit per email+IP+portal dan 20/jam per email; laporan layanan 3/jam per pelapor; pesanan 8 per 10 menit per IP. | NFR-10, 14.8 |
| 9 | **Backup** dikonkretkan: harian 02:00, simpan 14, verifikasi isi, perintah `mingle:backup` dan `mingle:restore`, uji restore tiap kuartal. | 4.6, 20 |
| 10 | **Staf produksi dibuat lewat konsol** (`mingle:buat-admin`), bukan seeder; password diminta interaktif. | NFR-07, 20 |

## B. Perbedaan teknis (tidak mengubah kebutuhan)
| # | Catatan |
|---|---|
| 11 | **Bagian 8 (API JSON `/api/...`) dibangun sebagai rute web Blade berbasis server**, bukan API JSON. Fungsinya sama dan otorisasinya tetap di server. Pemetaan: `GET /api/services` = `GET /katalog`; `GET /api/services/{id}` = `GET /jasa/{slug}`; `POST /api/orders` = `POST /jasa/{slug}/pesan`; `GET /api/orders/{code}` = `GET /pesanan/{kode}`; `POST /api/orders/{code}/payment` = `POST /pesanan/{kode}/transfer`; `POST /api/orders/{code}/review` = `POST /pesanan/{kode}/ulasan`; `POST /api/services/{id}/reports` = `POST /jasa/{slug}/lapor`; `/api/provider/*` = `/provider/*`; `/api/admin/*` = `/admin/*`; `/api/system/*` = `/sistem/*`. Jika dosen mensyaratkan API JSON, itu pekerjaan tambahan (lapisan `routes/api.php` memakai service yang sama). |
| 12 | Kolom tambahan di entitas bagian 6: `orders.service_title` (snapshot judul), `services.unit`, `services.deactivated_by_admin`, `categories.icon/color/sort_order`, `provider_profiles.skills/verified_by`, `payments.claimed_at` + `reference` unik, `service_reports.reporter_hash` (HMAC IP, bukan IP mentah), `audit_logs.actor_label/ip_hash`, `commissions.status`. |
| 13 | Format kode pesanan: `MNG-` + 6 karakter dari 31 simbol (tanpa I, L, O, 0, 1). |
| 14 | `Superadmin/Dev` memakai portal masuk yang sama dengan Admin (`/admin/masuk`) tetapi diarahkan ke `/sistem`. |
| 15 | Harga dan nominal disimpan sebagai bilangan bulat rupiah (tanpa desimal). |

## C. Perbaikan penomoran SRS
- FR-36, FR-37, FR-38 muncul dua kali (bagian 3.3 dan 3.6). Pertahankan satu definisi di bagian 3.6 dan hapus yang di bagian 3.3.
- Matriks traceability bagian 25 memetakan "Validasi Provider" ke FR-20, padahal definisinya FR-19 (FR-20 adalah aktivasi/penonaktifan).
- Bagian 9.2 butir 15 dan 24 (artefak) perlu diperbarui; gunakan `docs/TRACEABILITY.md` sebagai matriks yang sebenarnya.

## D. Hal yang SRS belum tetapkan dan perlu keputusan tim
1. Kebijakan retensi data (bagian 21 butir 9). Usulan ada di DEPLOYMENT.md bagian 9.
2. Apakah 2FA wajib untuk Admin sebelum produksi (lihat SECURITY.md, risiko 1).
3. Apakah dosen mensyaratkan API JSON (butir 11) atau cukup aplikasi web berbasis server.
4. Makna "75 pengguna" (akun terdaftar, peserta uji coba, atau pengguna bersamaan). Tiap makna punya bukti berbeda: jumlah akun di Akun Pengguna, daftar peserta UAT, atau hasil uji beban k6.
