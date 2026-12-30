<?php

namespace App\Console\Commands;

use App\Services\SystemService;
use Illuminate\Console\Command;

class SecurityCheckCommand extends Command
{
    protected $signature = 'mingle:cek-keamanan {--strict : gagal (exit 1) bila ada yang bukan "baik"}';

    protected $description = 'Periksa kesiapan keamanan konfigurasi (jalankan sebelum dan sesudah deploy)';

    public function handle(SystemService $system): int
    {
        $label = ['ok' => 'BAIK', 'warn' => 'PERHATIAN', 'bad' => 'BERMASALAH'];
        $checks = $system->health();

        $this->table(['Pemeriksaan', 'Status', 'Detail'], array_map(fn ($c) => [$c['label'], $label[$c['status']], $c['detail']], $checks));

        $bad = count(array_filter($checks, fn ($c) => $c['status'] === 'bad'));
        $warn = count(array_filter($checks, fn ($c) => $c['status'] === 'warn'));
        $this->line("Bermasalah: {$bad}, perhatian: {$warn}.");

        return ($bad > 0 || ($this->option('strict') && $warn > 0)) ? self::FAILURE : self::SUCCESS;
    }
}
