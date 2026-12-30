<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['desain', 'Desain & Kreativitas', 'palette', '#7C3AED', 'Poster, logo, konten media sosial, ilustrasi'],
            ['dokumen', 'Dokumen & Administrasi', 'files', '#2563EB', 'Merapikan dokumen, presentasi, proofreading'],
            ['edukasi', 'Pendidikan & Pembelajaran', 'book', '#0D9488', 'Les privat, konsultasi materi, pendampingan akademik'],
            ['event', 'Event & Dokumentasi', 'camera', '#D97706', 'Foto, video, persiapan acara kampus'],
            ['rumah', 'Kebersihan & Rumah Tangga', 'sparkle', '#16A34A', 'Bersih-bersih kos, merapikan kamar, pekerjaan rumah ringan'],
            ['antar', 'Pengantaran & Titip', 'truck', '#E11D48', 'Jastip barang legal, kurir makanan, pengantaran barang'],
            ['lain', 'Jasa Lainnya', 'box', '#64748B', 'Jasa yang belum masuk kategori lain dan sesuai kebijakan'],
        ];

        foreach ($rows as $i => [$slug, $name, $icon, $color, $desc]) {
            Category::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'color' => $color,
                'description' => $desc, 'sort_order' => $i, 'is_active' => true,
            ]);
        }
    }
}
