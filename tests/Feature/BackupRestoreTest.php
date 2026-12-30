<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BackupService;
use App\Services\SystemService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

/** Backup dan restore berjalan di database SQLite BERKAS sementara (bukan memori), tanpa RefreshDatabase. */
class BackupRestoreTest extends TestCase
{
    use MakesFixtures;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = tempnam(sys_get_temp_dir(), 'mingle-bk-').'.sqlite';
        touch($this->path);
        config(['database.connections.bk' => ['driver' => 'sqlite', 'database' => $this->path, 'prefix' => '', 'foreign_key_constraints' => true], 'database.default' => 'bk']);
        DB::purge('bk');
        Artisan::call('migrate', ['--database' => 'bk', '--force' => true]);
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        DB::purge('bk');
        @unlink($this->path);
        parent::tearDown();
    }

        public function test_backup_lalu_restore_mengembalikan_data(): void
    {
        $user = $this->makeUser(Role::Customer, ['name' => 'Budi Pulih', 'email' => 'budi.pulih@mingle.test']);

        $this->artisan('mingle:backup')->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('#^backups/mingle-\d{8}-\d{6}\.sqlite\.gz$#', $files[0]);
        $this->assertNotNull(SiteSetting::get('system.last_backup_at'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Backup database']);

        User::whereKey($user->id)->delete();
        $this->assertNull(User::where('email', 'budi.pulih@mingle.test')->first());

        $this->artisan('mingle:restore', ['berkas' => basename($files[0]), '--force' => true])->assertSuccessful();

        DB::purge('bk');
        $this->assertSame('Budi Pulih', User::where('email', 'budi.pulih@mingle.test')->value('name'));
            }

    public function test_restore_menolak_nama_berkas_berbahaya_atau_tidak_ada(): void
    {
        Storage::disk('local')->put('backups/mingle-20260101-000000.sqlite.gz', gzencode('bukan sqlite'));

        foreach (['../../.env', '../backups/mingle-20260101-000000.sqlite.gz', 'mingle-x.sqlite.gz', '/etc/passwd', 'mingle-20260101-000000.sql.gz;rm -rf', 'mingle-20260102-000000.sqlite.gz'] as $bad) {
            $this->artisan('mingle:restore', ['berkas' => $bad, '--force' => true])->assertFailed();
        }
        // Berkas bernama benar tetapi isinya bukan SQLite: ditolak dan dihapus, database tidak tersentuh.
        $this->artisan('mingle:restore', ['berkas' => 'mingle-20260101-000000.sqlite.gz', '--force' => true])->assertFailed();
        $this->assertGreaterThan(0, filesize($this->path));
            }

    public function test_restore_tanpa_konfirmasi_dibatalkan(): void
    {
        Storage::disk('local')->put('backups/mingle-20260101-000000.sqlite.gz', gzencode("SQLite format 3\0data"));

        $this->artisan('mingle:restore', ['berkas' => 'mingle-20260101-000000.sqlite.gz'])->expectsConfirmation('Ini MENIMPA seluruh data saat ini dengan isi mingle-20260101-000000.sqlite.gz. Lanjutkan?', 'no')->assertFailed();
    }

    public function test_backup_lama_dipangkas_dan_daftar_tampil(): void
    {
        foreach (range(1, 6) as $i) {
            Storage::disk('local')->put(sprintf('backups/mingle-2026010%d-000000.sqlite.gz', $i), 'x');
        }
        Storage::disk('local')->put('backups/catatan-saya.txt', 'jangan dihapus');

        $this->assertSame(3, app(BackupService::class)->prune(3));
        $left = array_map('basename', Storage::disk('local')->files('backups'));
        $this->assertContains('catatan-saya.txt', $left);
        $this->assertCount(4, $left);
        $this->artisan('mingle:restore')->assertSuccessful();
    }

    public function test_backup_gagal_dengan_pesan_jelas_untuk_sqlite_memori(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

        $this->artisan('mingle:backup')->assertFailed();
        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    /* ---------- MySQL: perintah dibuat aman (tidak dijalankan di sini) ---------- */

    public function test_perintah_mysqldump_tanpa_shell_dan_password_lewat_lingkungan(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1', 'database.connections.mysql.port' => '3306',
            'database.connections.mysql.username' => 'mingle_app', 'database.connections.mysql.password' => 'R4h4sia!Besar', 'database.connections.mysql.database' => 'mingle; rm -rf /']);

        foreach ([app(BackupService::class)->dumpCommand(), app(BackupService::class)->restoreCommand()] as $c) {
            $this->assertIsArray($c['cmd'], 'argumen berupa array: tidak diteruskan ke shell');
            $this->assertStringNotContainsString('R4h4sia', implode(' ', $c['cmd']), 'password tidak boleh ada di argumen');
            $this->assertSame('R4h4sia!Besar', $c['env']['MYSQL_PWD']);
            $this->assertContains('--user=mingle_app', $c['cmd']);
            $this->assertSame('mingle; rm -rf /', end($c['cmd']), 'nama database tetap satu argumen utuh');
        }
        $this->assertContains('--single-transaction', app(BackupService::class)->dumpCommand()['cmd']);
    }

    /* ---------- kesehatan dan pemeriksaan keamanan ---------- */

    public function test_status_backup_terakhir_di_pemeriksaan_kesehatan(): void
    {
        $find = fn () => collect(app(SystemService::class)->health())->firstWhere('label', 'Backup terakhir');

        $this->assertSame('warn', $find()['status']);
        SiteSetting::put('system.last_backup_at', now()->subHours(3)->toIso8601String());
        $this->assertSame('ok', $find()['status']);
        SiteSetting::put('system.last_backup_at', now()->subDays(5)->toIso8601String());
        $this->assertSame('warn', $find()['status']);
    }
}
