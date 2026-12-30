<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class OpsCommandsTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private const PQ = 'Password (minimal 12 karakter, huruf besar-kecil, angka, simbol)';

    /* ---------- mingle:buat-admin ---------- */

    private function createStaff(array $opts, string $pw, ?string $confirm = null)
    {
        return $this->artisan('mingle:buat-admin', $opts)->expectsQuestion(self::PQ, $pw)->expectsQuestion('Ulangi password', $confirm ?? $pw);
    }

    public function test_buat_admin_membuat_akun_yang_bisa_login_tanpa_membocorkan_password(): void
    {
        $this->withoutVite();

        $this->createStaff(['--role' => 'admin', '--name' => 'Staf Baru', '--email' => 'Staf@Mingle.Test'], 'Sandi-Kuat-2026!x')
            ->doesntExpectOutputToContain('Sandi-Kuat-2026!x')->assertSuccessful();

        $user = User::where('email', 'staf@mingle.test')->firstOrFail();
        $this->assertSame(Role::Admin, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame('Sandi-Kuat-2026!x', $user->getRawOriginal('password'));
        $this->post('/admin/masuk', ['email' => 'staf@mingle.test', 'password' => 'Sandi-Kuat-2026!x'])->assertRedirect(route('admin.dashboard'));

        $log = AuditLog::where('action', 'Buat akun staf')->firstOrFail();
        $this->assertStringNotContainsString('Sandi-Kuat', json_encode($log->getAttributes()));
    }

    public function test_buat_superadmin_dan_penolakan_input_tidak_valid(): void
    {
        $this->createStaff(['--role' => 'superadmin', '--name' => 'Dev Baru', '--email' => 'dev2@mingle.test'], 'Sandi-Kuat-2026!x')->assertSuccessful();
        $this->assertSame(Role::Superadmin, User::where('email', 'dev2@mingle.test')->first()->role);

        $this->createStaff(['--name' => 'Lemah', '--email' => 'lemah@mingle.test'], 'pendek')->assertFailed();
        $this->createStaff(['--name' => 'Tanpa Simbol', '--email' => 'ts@mingle.test'], 'SandiKuat2026abc')->assertFailed();
        $this->createStaff(['--name' => 'Beda', '--email' => 'beda@mingle.test'], 'Sandi-Kuat-2026!x', 'Sandi-Lain-2026!y')->assertFailed();
        $this->artisan('mingle:buat-admin', ['--role' => 'provider', '--name' => 'X Y Z', '--email' => 'x@mingle.test'])->assertFailed();
        $this->artisan('mingle:buat-admin', ['--name' => 'Ganda', '--email' => 'dev2@mingle.test'])->assertFailed();
        $this->assertNull(User::where('email', 'lemah@mingle.test')->first());
        $this->assertNull(User::where('email', 'beda@mingle.test')->first());
    }

    /* ---------- pemeriksaan keamanan ---------- */

    public function test_cek_keamanan_gagal_di_produksi_yang_salah_konfigurasi(): void
    {
        $this->artisan('mingle:cek-keamanan')->assertSuccessful();   // lokal: hanya perhatian
        $this->artisan('mingle:cek-keamanan', ['--strict' => true])->assertFailed();

        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => true, 'app.url' => 'http://situs.example']);
        $this->artisan('mingle:cek-keamanan')->assertFailed();
    }
}
