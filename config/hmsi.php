<?php

return [

    // Rahasia stabil untuk hash pengunjung. Isi VISITOR_HASH_SALT di .env (terpisah dari APP_KEY).
    // Zona waktu aplikasi. config/app.php bawaan Laravel 13 meng-hardcode 'UTC', sehingga APP_TIMEZONE di .env
    // tidak berpengaruh; HMSI_TIMEZONE (default WIB) diterapkan di AppServiceProvider agar jadwal terbit & agenda memakai WIB.
    'timezone' => env('HMSI_TIMEZONE', 'Asia/Jakarta'),

    'visitor_salt' => env('VISITOR_HASH_SALT') ?: env('APP_KEY'),

    // Retensi statistik pengunjung (bulan).
    'pageview_retention_months' => 12,

    // Menu hanya tampil bila 'ready' => true. Ubah ke true saat fitur selesai dibangun.
    'admin_menu' => [
        ['label' => 'Dashboard',          'route' => 'admin.dashboard',       'match' => ['admin.dashboard'], 'ready' => true],
        ['label' => 'Kabinet Aktif',      'route' => 'admin.cabinets.index',  'match' => ['admin.cabinets.index', 'admin.cabinets.create', 'admin.cabinets.edit', 'admin.cabinets.show'], 'ready' => true],
        ['label' => 'Histori Kabinet',    'route' => 'admin.cabinets.history', 'match' => ['admin.cabinets.history'], 'ready' => true],
        ['label' => 'Program Kerja',      'route' => 'admin.programs.index', 'match' => ['admin.programs.*'], 'ready' => true],
        ['label' => 'Berita & Artikel',   'route' => 'admin.articles.index', 'match' => ['admin.articles.*', 'admin.categories.*'], 'ready' => true],
        ['label' => 'Agenda Kegiatan',    'route' => 'admin.events.index', 'match' => ['admin.events.*'], 'ready' => true],
        ['label' => 'Galeri/Media',       'route' => 'admin.media.index', 'match' => ['admin.media.*', 'admin.galleries.*'], 'ready' => true],
        ['label' => 'Merchandise',        'route' => 'admin.merch.index', 'match' => ['admin.merch.*', 'admin.merch-categories.*', 'admin.merch-contacts.*'], 'ready' => true],
        ['label' => 'Statistik Pengunjung', 'route' => 'admin.stats.index', 'match' => ['admin.stats.*'], 'ready' => true],
        ['label' => 'Pengaturan Website', 'route' => 'admin.settings.edit', 'match' => ['admin.settings.*'], 'ready' => true],
        ['label' => 'Pengelolaan Akun',   'route' => 'admin.users.index',     'match' => ['admin.users.*'], 'roles' => ['super_admin'], 'ready' => true],
        ['label' => 'Audit Log',          'route' => 'admin.audit.index', 'match' => ['admin.audit.*'], 'roles' => ['super_admin'], 'ready' => true],
    ],

    // Menu publik. Item dengan 'children' tampil sebagai dropdown (di layar kecil diratakan).
    'public_menu' => [
        ['label' => 'Beranda', 'route' => 'home', 'ready' => true],
        ['label' => 'Profil', 'ready' => true, 'children' => [
            ['label' => 'Tentang', 'route' => 'about'],
            ['label' => 'Struktur', 'route' => 'structure', 'match' => ['structure']],
            ['label' => 'Arsip Kabinet', 'route' => 'archive.index', 'match' => ['archive.*']],
            ['label' => 'Program Kerja', 'route' => 'programs.index', 'match' => ['programs.*']],
            ['label' => 'Kontak', 'route' => 'contact'],
        ]],
        ['label' => 'Berita', 'route' => 'news.index', 'match' => ['news.*'], 'ready' => true],
        ['label' => 'Event', 'route' => 'events.index', 'match' => ['events.*'], 'ready' => true],
        ['label' => 'Galeri', 'route' => 'gallery.index', 'match' => ['gallery.*'], 'ready' => true],
        ['label' => 'Merchandise', 'route' => 'merch.index', 'match' => ['merch.*'], 'ready' => true],
        ['label' => 'Aspirasi', 'route' => 'aspirasi', 'ready' => true],
    ],
];
