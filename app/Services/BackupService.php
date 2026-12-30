<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Backup dan restore database (SRS 4.6). Aman dari injeksi perintah: tidak memakai shell, argumen berupa array,
 * dan password database dikirim lewat variabel lingkungan MYSQL_PWD (tidak muncul di daftar proses).
 */
class BackupService
{
    private function conn(): array
    {
        return config('database.connections.'.config('database.default'));
    }

    private function driver(): string
    {
        return (string) ($this->conn()['driver'] ?? '');
    }

    public function dir(): string
    {
        return trim((string) config('mingle.backup.dir'), '/');
    }

    private function absolute(string $relative): string
    {
        return Storage::disk('local')->path($relative);
    }

    /** @return array{cmd: list<string>, env: array<string,string>} */
    public function dumpCommand(): array
    {
        $c = $this->conn();

        return [
            'cmd' => [config('mingle.backup.mysqldump'), '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'], '--single-transaction', '--no-tablespaces', '--default-character-set=utf8mb4', $c['database']],
            'env' => ['MYSQL_PWD' => (string) ($c['password'] ?? '')],
        ];
    }

    /** @return array{cmd: list<string>, env: array<string,string>} */
    public function restoreCommand(): array
    {
        $c = $this->conn();

        return [
            'cmd' => [config('mingle.backup.mysql'), '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'], '--default-character-set=utf8mb4', $c['database']],
            'env' => ['MYSQL_PWD' => (string) ($c['password'] ?? '')],
        ];
    }

    /** Buat backup berkas .gz di storage/app/private/backups. Mengembalikan path relatif. */
    public function create(bool $withFiles = false): string
    {
        $driver = $this->driver();
        $stamp = now()->format('Ymd-His');
        Storage::disk('local')->makeDirectory($this->dir());

        if ($driver === 'sqlite') {
            $source = (string) $this->conn()['database'];
            if ($source === ':memory:' || ! is_file($source)) {
                throw new RuntimeException('Database SQLite berupa memori atau berkas tidak ditemukan.');
            }
            $relative = $this->dir()."/mingle-{$stamp}.sqlite.gz";
            file_put_contents($this->absolute($relative), gzencode((string) file_get_contents($source), 9));
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $relative = $this->dir()."/mingle-{$stamp}.sql.gz";
            $this->dumpMysql($this->absolute($relative));
        } else {
            throw new RuntimeException("Driver database {$driver} belum didukung untuk backup.");
        }

        $this->verify($relative);
        if ($withFiles) {
            $this->zipFiles($this->dir()."/mingle-{$stamp}-files.zip");
        }
        $this->prune();

        SiteSetting::put('system.last_backup_at', now()->toIso8601String());
        AuditLog::record('Backup database', 'backup', basename($relative), 'Ukuran '.Storage::disk('local')->size($relative).' byte'.($withFiles ? ' (+file unggahan)' : ''), 'Sistem');

        return $relative;
    }

    private function dumpMysql(string $target): void
    {
        ['cmd' => $cmd, 'env' => $env] = $this->dumpCommand();
        $gz = gzopen($target, 'wb9');
        $stderr = '';
        $process = new Process($cmd, null, $env, null, 3600);
        $process->run(function ($type, $buffer) use ($gz, &$stderr) {
            $type === Process::OUT ? gzwrite($gz, $buffer) : $stderr .= $buffer;
        });
        gzclose($gz);

        if (! $process->isSuccessful()) {
            @unlink($target);
            throw new RuntimeException('mysqldump gagal: '.trim(preg_replace('/\s+/', ' ', $stderr)));
        }
    }

    /** Pastikan berkas backup bisa dibaca dan isinya masuk akal. */
    public function verify(string $relative): void
    {
        $head = '';
        $gz = @gzopen($this->absolute($relative), 'rb');
        if (! $gz) {
            throw new RuntimeException('Berkas backup tidak bisa dibuka.');
        }
        while (! gzeof($gz) && strlen($head) < 65536) {
            $head .= (string) gzread($gz, 8192);
        }
        gzclose($gz);

        $ok = str_ends_with($relative, '.sqlite.gz') ? str_starts_with($head, 'SQLite format 3') : str_contains($head, 'CREATE TABLE');
        if (! $ok) {
            @unlink($this->absolute($relative));
            throw new RuntimeException('Isi backup tidak valid, berkas dihapus.');
        }
    }

    private function zipFiles(string $relative): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi zip PHP tidak aktif, tidak bisa mem-backup file unggahan.');
        }
        $zip = new ZipArchive;
        $zip->open($this->absolute($relative), ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (Storage::disk('local')->allFiles('media') as $file) {
            $zip->addFile($this->absolute($file), $file);
        }
        $zip->close();
    }

    /** Hapus backup lama, sisakan $keep yang terbaru. Mengembalikan jumlah berkas yang dihapus. */
    public function prune(?int $keep = null): int
    {
        $keep ??= (int) config('mingle.backup.keep');
        $disk = Storage::disk('local');
        $files = collect($disk->files($this->dir()))->filter(fn ($f) => str_starts_with(basename($f), 'mingle-'))
            ->sortByDesc(fn ($f) => $disk->lastModified($f).$f)->values();

        $old = $files->slice($keep);
        $old->each(fn ($f) => $disk->delete($f));

        return $old->count();
    }

    /** @return list<array{name:string,size:int,at:string}> */
    public function list(): array
    {
        $disk = Storage::disk('local');

        return collect($disk->files($this->dir()))->filter(fn ($f) => str_starts_with(basename($f), 'mingle-'))
            ->sortDesc()->map(fn ($f) => ['name' => basename($f), 'size' => $disk->size($f), 'at' => date('Y-m-d H:i', $disk->lastModified($f))])->values()->all();
    }

    /** Pulihkan dari berkas backup. HANYA nama berkas di folder backup yang diterima (anti path traversal). */
    public function restore(string $name): void
    {
        if ($name !== basename($name) || ! preg_match('/^mingle-\d{8}-\d{6}\.(sql|sqlite)\.gz$/', $name)) {
            throw new RuntimeException('Nama berkas backup tidak valid.');
        }
        $relative = $this->dir().'/'.$name;
        if (! Storage::disk('local')->exists($relative)) {
            throw new RuntimeException("Berkas {$name} tidak ditemukan di storage/app/private/{$this->dir()}.");
        }
        $this->verify($relative);

        $driver = $this->driver();
        if ($driver === 'sqlite' && str_ends_with($name, '.sqlite.gz')) {
            $target = (string) $this->conn()['database'];
            DB::disconnect();
            file_put_contents($target, (string) gzdecode((string) file_get_contents($this->absolute($relative))));

            return;
        }
        if (in_array($driver, ['mysql', 'mariadb'], true) && str_ends_with($name, '.sql.gz')) {
            ['cmd' => $cmd, 'env' => $env] = $this->restoreCommand();
            $process = new Process($cmd, null, $env, null, 3600);
            $process->setInput(fopen('compress.zlib://'.$this->absolute($relative), 'rb'));
            $process->run();
            if (! $process->isSuccessful()) {
                throw new RuntimeException('Restore gagal: '.trim(preg_replace('/\s+/', ' ', $process->getErrorOutput())));
            }

            return;
        }

        throw new RuntimeException("Berkas {$name} tidak cocok dengan driver database {$driver}.");
    }
}
