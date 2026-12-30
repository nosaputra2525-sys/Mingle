<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CategorySeeder::class, SiteSettingSeeder::class]);

        // Data demo (akun dan jasa contoh) tidak pernah dibuat di produksi.
        if (! app()->environment('production')) {
            $this->call([DemoSeeder::class, DemoOrderSeeder::class]);
        }
    }
}
