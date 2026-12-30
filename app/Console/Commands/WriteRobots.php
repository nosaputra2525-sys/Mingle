<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WriteRobots extends Command
{
    protected $signature = 'hmsi:robots {--url= : Alamat situs, mis. https://himpunan.example.ac.id (bawaan: APP_URL)}';

    protected $description = 'Tulis public/robots.txt lengkap dengan alamat peta situs (jalankan saat deployment).';

    public function handle(): int
    {
        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');

        if (! filter_var($base, FILTER_VALIDATE_URL) || ! in_array(parse_url($base, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $this->error('Alamat situs tidak valid. Isi APP_URL di .env atau gunakan --url=https://domain-anda');

            return self::FAILURE;
        }

        $content = "User-agent: *\n"
            ."Disallow: /aspirasi/qr.svg\n"
            ."Disallow: /merchandise/*/pesan/\n"
            ."\n"
            ."Sitemap: {$base}/sitemap.xml\n";

        file_put_contents(public_path('robots.txt'), $content);
        $this->info("robots.txt ditulis dengan peta situs {$base}/sitemap.xml");

        return self::SUCCESS;
    }
}
