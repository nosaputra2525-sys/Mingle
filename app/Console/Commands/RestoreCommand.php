<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreCommand extends Command
{
    protected $signature = 'mingle:restore {berkas? : nama berkas, contoh mingle-20261120-020000.sql.gz} {--force : lewati konfirmasi}';

    protected $description = 'Pulihkan database dari backup (MENIMPA data saat ini)';

    public function handle(BackupService $backup): int
    {
        $name = $this->argument('berkas');
        if (! $name) {
            $list = $backup->list();
            if ($list === []) {
                $this->error('Belum ada backup.');

                return self::FAILURE;
            }
            $this->table(['Berkas', 'Ukuran (byte)', 'Waktu'], array_map(fn ($r) => [$r['name'], $r['size'], $r['at']], $list));
            $this->line('Jalankan ulang dengan nama berkas: php artisan mingle:restore NAMA-BERKAS');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Ini MENIMPA seluruh data saat ini dengan isi {$name}. Lanjutkan?", false)) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        try {
            $backup->restore($name);
        } catch (Throwable $e) {
            $this->error('Restore gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restore selesai. Jalankan: php artisan optimize:clear');

        return self::SUCCESS;
    }
}
