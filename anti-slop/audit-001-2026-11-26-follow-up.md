# Tindak Lanjut Audit UI Motion dan Dekorasi

Tanggal: 2026-11-26  
Audit asal: `audit-001-2026-11-26.md`  
Temuan disetujui: 1, 2, 3  
Solusi ambient: statis

## Perubahan

1. Preferensi `prefers-reduced-motion` kini dipantau lewat event `change`. Saat pengguna mengaktifkannya, efek pointer dan ripple dihentikan, style transform dibersihkan, dan animasi penghitung yang sedang berjalan diselesaikan ke nilai akhirnya.
2. View Transition dan durasi animasinya kini hanya diaktifkan dalam `prefers-reduced-motion: no-preference`.
3. Loop `liquid-morph` ambient dihapus. Gradien glow statis tetap ada sehingga lapisan warna/depth masih terlihat tanpa gerakan otomatis.
4. CSS reduced-motion juga meniadakan transisi header dan kilau dekoratif tombol/kartu. Spinner tombol berubah menjadi cincin statis agar status proses tetap terlihat tanpa animasi.

## Verifikasi

- `node --check resources/js/ui.js`: lulus.
- `npm run build` setelah perubahan akhir: lulus.
- Halaman lokal MINGLE merespons HTTP 200.
- Uji browser: pointerdown pada tombol membuat ripple saat motion diizinkan; setelah preferensi diganti ke reduced-motion, ripple dibersihkan.
- Uji browser reduced-motion: animasi pseudo-element ambient bernilai `none`; kilau tombol disembunyikan; aturan transisi tidak aktif.
- Uji viewport 390 × 844 dengan skema gelap: lebar dokumen 375 px dan lebar scroll 375 px, tidak ada overflow horizontal; tidak ada error console.

Uji browser di atas mencakup area yang berubah. Tidak dilakukan click-through menyeluruh pada semua alur marketplace karena tidak diubah oleh temuan ini.
