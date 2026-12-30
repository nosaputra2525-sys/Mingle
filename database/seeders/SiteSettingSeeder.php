<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'landing.badge' => 'Dikerjakan penyedia terverifikasi di Bandung',
            'landing.title' => 'Temukan jasa yang',
            'landing.title_accent' => 'kamu butuhkan!',
            'provider.form_url' => '',
            'landing.description' => 'Dari desain poster sampai les privat dan bersih-bersih kos. Pesan tanpa akun, lacak dengan satu kode.',
            'contact.email' => 'halo@mingle.id',
            'social.instagram' => '@mingle.id',
            'social.tiktok' => '@mingle.id',
            'footer.text' => '© 2026 MINGLE · Connect. Collaborate. Grow.',
        ];

        foreach ($defaults as $key => $value) {
            // Tidak menimpa nilai yang sudah diubah Admin.
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
