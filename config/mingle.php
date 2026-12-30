<?php

return [
    // Komisi platform dalam basis poin (300 = 3%). Disalin ke tiap pesanan saat lunas, jadi perubahan tidak memengaruhi pesanan lama.
    'commission_bps' => 300,

    'payment_methods' => ['Transfer Bank', 'QRIS', 'E-wallet'],

    // Rekening tujuan transfer (bukan rahasia, tampil ke customer). Isi lewat .env.
    'bank' => [
        'name' => env('MINGLE_BANK_NAME', 'BCA'),
        'number' => env('MINGLE_BANK_NUMBER', '0000 0000 00'),
        'holder' => env('MINGLE_BANK_HOLDER', 'MINGLE Indonesia'),
    ],

    // Backup database (dan opsional file unggahan). Jumlah backup yang disimpan = keep.
    'backup' => [
        'dir' => 'backups',
        'keep' => 14,
        'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
        'mysql' => env('MYSQL_PATH', 'mysql'),
    ],

    // Di belakang reverse proxy (Nginx/Cloudflare): isi IP proxy dipisah koma, atau * bila proxy tepercaya sepenuhnya.
    // Perlu agar HTTPS dan IP asli pengunjung (untuk pembatasan percobaan) terbaca benar.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Batas percobaan login ke SATU email dari semua IP (serangan terdistribusi), per jam.
    'login' => ['max_per_email_hour' => 20],

    // NFR-10: pembatasan percobaan pelacakan kode pesanan.
    'tracking' => ['max_failures' => 5, 'lock_seconds' => 30],

    // NFR-11 / 14.8: perlindungan spam pada laporan layanan.
    'reports' => [
        'max_per_hour' => 3,
        'reasons' => ['Dugaan penipuan', 'Pelanggaran kebijakan', 'Informasi jasa menyesatkan', 'Layanan membahayakan', 'Merugikan pihak lain'],
    ],
];
