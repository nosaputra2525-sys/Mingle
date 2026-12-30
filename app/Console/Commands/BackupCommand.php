<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupCommand extends Command
{
    protected $signature = 'mingle:backup {--files : sertakan juga file unggahan (zip)}';

    protected $description = 'Backup database MINGLE ke storage/app/private/backups dan hapus backup lama';

    public function handle(BackupService $backup): int
    {
        try {
            $file = $backup->create((bool) $this->option('files'));
        } catch (Throwable $e) {
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup selesai: storage/app/private/{$file}");
        $this->line('Salin berkas ini ke tempat lain (bukan server yang sama). Backup yang hanya ada di satu server bukan backup.');

        return self::SUCCESS;
    }
}
