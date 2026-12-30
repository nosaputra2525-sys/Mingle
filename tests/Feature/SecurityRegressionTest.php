<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

/** SRS 17.3 dan NFR-06: pagar pengaman agar celah klasik tidak masuk lagi lewat perubahan kode berikutnya. */
class SecurityRegressionTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function files(string $dir, string $ext): array
    {
        $out = [];
        foreach ((new Finder)->files()->in(base_path($dir))->name("*.{$ext}") as $f) {
            $out[str_replace('\\', '/', $f->getRelativePathname())] = (string) file_get_contents($f->getRealPath());
        }

        return $out;
    }

    /* ---------- pemindaian kode ---------- */

    public function test_tidak_ada_fungsi_eksekusi_kode_atau_perintah_di_aplikasi(): void
    {
        $pattern = '/(?<![\w>:$\\\\])(eval|exec|shell_exec|system|passthru|popen|proc_open|unserialize|assert|create_function)\s*\(/';

        foreach ($this->files('app', 'php') as $file => $code) {
            $code = preg_replace('~/\*.*?\*/|//[^\n]*|#[^\n]*~s', '', $code); // abaikan komentar
            $this->assertSame(0, preg_match($pattern, $code), "Fungsi berbahaya ditemukan di app/{$file}");
        }
    }

    public function test_pemanggilan_proses_hanya_di_layanan_backup_dan_tanpa_shell(): void
    {
        foreach ($this->files('app', 'php') as $file => $code) {
            if (str_contains($code, 'fromShellCommandline')) {
                $this->fail("fromShellCommandline dipakai di app/{$file}");
            }
            if (preg_match('/new\s+Process\s*\(/', $code) && $file !== 'Services/BackupService.php') {
                $this->fail("Process dipakai di app/{$file}; hanya BackupService yang boleh.");
            }
        }
        $this->assertTrue(true);
    }

    public function test_sql_mentah_hanya_berupa_literal_tetap_tanpa_interpolasi_variabel(): void
    {
        $call = '/(whereRaw|selectRaw|orderByRaw|havingRaw|groupByRaw|DB::raw|DB::select|DB::statement|DB::unprepared|DB::insert|DB::update|DB::delete)\(\s*(.)/';
        $literal = '/(?:whereRaw|selectRaw|orderByRaw|havingRaw|groupByRaw|DB::raw|DB::select|DB::statement|DB::unprepared|DB::insert|DB::update|DB::delete)\(\s*(["\'])((?:\\\\.|(?!\1).)*)\1/s';
        $found = 0;

        foreach ($this->files('app', 'php') as $file => $code) {
            preg_match_all($call, $code, $calls, PREG_SET_ORDER);
            foreach ($calls as $c) {
                $this->assertContains($c[2], ['"', "'"], "SQL mentah dengan argumen dinamis di app/{$file}");
                $found++;
            }
            preg_match_all($literal, $code, $lits, PREG_SET_ORDER);
            foreach ($lits as $l) {
                $this->assertStringNotContainsString('$', $l[2], "Variabel di dalam SQL mentah di app/{$file}: {$l[2]}");
            }
        }
        $this->assertGreaterThan(0, $found, 'pemindai tidak menemukan apa pun (pola rusak?)');
    }

    public function test_view_tanpa_output_mentah_style_inline_skrip_inline_atau_event_handler(): void
    {
        foreach ($this->files('resources/views', 'php') as $file => $html) {
            $this->assertStringNotContainsString('{!!', $html, "{!! !!} (tanpa escape) di {$file}");
            $this->assertSame(0, preg_match('/\sstyle\s*=/i', $html), "Atribut style inline di {$file} (diblokir CSP produksi)");
            $this->assertSame(0, preg_match('/<script(?![^>]*\ssrc=)/i', $html), "Skrip inline di {$file}");
            $this->assertSame(0, preg_match('/\son[a-z]+\s*=\s*["\']/i', $html), "Event handler inline di {$file}");
            $this->assertSame(0, preg_match('/javascript:/i', $html), "URL javascript: di {$file}");
        }
    }

    public function test_tidak_ada_guarded_kosong_dan_kolom_sensitif_tidak_mass_assignable(): void
    {
        $forbidden = [
            'User' => ['role', 'is_active', 'email_verified_at', 'last_login_at'],
            'ProviderProfile' => ['provider_type', 'verification_status', 'user_id', 'verified_by', 'photo_media_id'],
            'Service' => ['status', 'provider_id', 'moderated_by', 'deactivated_by_admin', 'slug'],
            'Order' => ['price', 'status', 'order_code', 'provider_id', 'user_id', 'service_id', 'service_title'],
            'Payment' => ['amount', 'status', 'order_id', 'recorded_by', 'paid_at', 'claimed_at'],
            'Review' => ['order_id', 'service_id'],
            'Complaint' => ['status', 'handled_by', 'order_id'],
            'ServiceReport' => ['status', 'handled_by', 'service_id', 'reporter_hash'],
        ];

        foreach (glob(app_path('Models/*.php')) as $path) {
            $name = basename($path, '.php');
            $this->assertStringNotContainsString('$guarded', (string) file_get_contents($path), "{$name} memakai \$guarded");
            $model = new ('App\\Models\\'.$name);
            foreach ($forbidden[$name] ?? [] as $col) {
                $this->assertNotContains($col, $model->getFillable(), "{$name}::\${$col} tidak boleh mass-assignable");
            }
        }
        $this->assertSame([], (new \App\Models\Commission)->getFillable());
        $this->assertSame([], (new \App\Models\AuditLog)->getFillable());
    }

    public function test_folder_publik_bersih_dari_berkas_sensitif(): void
    {
        $bad = ['.env', '.sql', '.sqlite', '.bak', '.log', '.zip', '.gz', '.git', 'phpinfo', 'composer.json', 'backup'];
        foreach ((new Finder)->files()->ignoreDotFiles(false)->in(public_path())->exclude('build') as $f) {
            foreach ($bad as $needle) {
                $this->assertStringNotContainsString($needle, strtolower($f->getFilename()), 'Berkas mencurigakan di public/: '.$f->getRelativePathname());
            }
        }
    }

    /* ---------- CSRF ---------- */

    public function test_semua_rute_pengubah_data_berada_di_grup_web_yang_ber_csrf(): void
    {
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (array_diff($route->methods(), ['GET', 'HEAD']) === []) {
                continue;
            }
            $this->assertContains('web', $route->gatherMiddleware(), 'Rute tanpa grup web (CSRF): '.$route->uri());
            $count++;
        }
        $this->assertGreaterThan(40, $count);
    }

    /** SRS 11 butir 10 dan BR-15: data yang sudah punya transaksi tidak boleh hilang karena penghapusan sembarangan. */
    public function test_data_dengan_transaksi_tidak_bisa_dihapus_permanen(): void
    {
        $provider = $this->makeProvider();
        $service = $this->makeService($provider->providerProfile);
        app(\App\Services\OrderService::class)->create($service, $this->orderData());

        foreach ([fn () => $service->forceDelete(), fn () => $provider->providerProfile->forceDelete(), fn () => Order::first()->delete()] as $i => $delete) {
            try {
                $delete();
                $this->fail("Penghapusan permanen #{$i} seharusnya ditolak basis data.");
            } catch (\Illuminate\Database\QueryException) {
                $this->assertSame(1, Order::count());
            }
        }

        Service::find($service->id)->delete(); // soft delete boleh: riwayat pesanan tetap utuh
        $this->assertSame(1, Order::count());
        $this->assertNotNull(Order::first()->service_title);
    }

    public function test_rute_penyajian_disk_privat_laravel_tidak_terbuka(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();

        $this->assertNotContains('storage/{path}', $uris, "Set 'serve' => false pada disk local di config/filesystems.php");
        $this->get('/storage/media/apa-saja.jpg')->assertNotFound();
    }

    public function test_permintaan_tanpa_token_csrf_ditolak_419_dan_dengan_token_diteruskan(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $user = $this->makeUser(Role::Customer);

        $this->post('/masuk', ['email' => $user->email, 'password' => $this->password])->assertStatus(419);
        $this->assertGuest();
        $this->post('/lacak', ['code' => 'MNG-AAAAAA'])->assertStatus(419);

        $this->withSession(['_token' => 'token-uji'])->post('/masuk', ['_token' => 'token-uji', 'email' => $user->email, 'password' => $this->password])->assertRedirect(route('customer.home'));
    }

    /* ---------- header, cookie, dan cache ---------- */

    public function test_header_produksi_memuat_csp_ketat_dan_hsts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $res = $this->get('/masuk')->assertOk();
        $csp = (string) $res->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringContainsString('max-age=31536000', (string) $res->headers->get('Strict-Transport-Security'));
        $res->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_halaman_yang_login_tidak_di_cache_tetapi_gambar_publik_boleh(): void
    {
        $customer = $this->makeUser(Role::Customer);

        // Tamu: halaman publik tidak dipaksa no-store.
        $this->assertStringNotContainsString('no-store', (string) $this->get('/katalog')->headers->get('Cache-Control'));
        // Sudah login: tidak boleh tersimpan di cache/riwayat browser.
        $this->actingAs($customer)->get('/akun')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_cookie_dan_konfigurasi_sesi_aman(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    /* ---------- kredensial ---------- */

    public function test_password_tersimpan_sebagai_hash_dan_tidak_pernah_muncul_di_audit_atau_respons(): void
    {
        $user = $this->makeUser(Role::Customer);
        $raw = $user->getRawOriginal('password');

        $this->assertNotSame($this->password, $raw);
        $this->assertTrue(Hash::check($this->password, $raw));
        $this->assertMatchesRegularExpression('/^\$2y\$/', $raw);
        $this->assertArrayNotHasKey('password', $user->toArray());

        $this->post('/masuk', ['email' => $user->email, 'password' => $this->password]);
        $this->assertSame(0, DB::table('audit_logs')->where('description', 'like', '%'.$this->password.'%')->count());
    }

    public function test_serangan_terdistribusi_ke_satu_email_dari_banyak_ip_tetap_terkunci(): void
    {
        $user = $this->makeUser(Role::Customer);

        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.1.1.{$i}"])->post('/masuk', ['email' => $user->email, 'password' => 'salah-total-123'])->assertSessionHasErrors('email');
        }

        // IP baru yang belum pernah mencoba, dengan password BENAR, tetap ditolak karena akunnya sedang diserang.
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2'])->post('/masuk', ['email' => $user->email, 'password' => $this->password])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak', (string) $this->firstError());
        $this->assertGuest();

        // Akun lain dari IP yang sama tidak ikut terkunci.
        $other = $this->makeUser(Role::Customer);
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2'])->post('/masuk', ['email' => $other->email, 'password' => $this->password])->assertRedirect();
    }

    /* ---------- performa: cegah N+1 ---------- */

    public function test_jumlah_query_katalog_tidak_bertambah_seiring_jumlah_jasa(): void
    {
        $provider = $this->makeProvider();
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/katalog')->assertOk();
            $this->get('/')->assertOk();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 3) as $i) {
            $this->makeService($provider->providerProfile, title: "Jasa Awal {$i}");
        }
        $count(); // pemanasan: pengaturan situs dimuat sekali per request pertama
        $small = $count();

        foreach (range(1, 9) as $i) {
            $this->makeService($provider->providerProfile, title: "Jasa Tambahan {$i}");
        }
        $large = $count();

        $this->assertSame($small, $large, "Query bertambah dari {$small} ke {$large}: kemungkinan N+1");
        $this->assertLessThanOrEqual(30, $large);
    }

    public function test_jumlah_query_daftar_pesanan_provider_dan_admin_tidak_bertambah(): void
    {
        $provider = $this->makeProvider();
        $admin = $this->makeUser(Role::Admin);
        $service = $this->makeService($provider->providerProfile);
        $make = fn () => app(\App\Services\OrderService::class)->create($service, $this->orderData());
        $count = function () use ($provider, $admin) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($provider)->get('/provider/pesanan')->assertOk();
            $this->actingAs($admin)->get('/admin/pesanan')->assertOk();
            $this->actingAs($admin)->get('/admin/pembayaran?status=pending')->assertOk();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 2) as $i) {
            $make();
        }
        $count();
        $small = $count();
        foreach (range(1, 8) as $i) {
            $make();
        }
        $this->assertSame($small, $count());
        $this->assertSame(10, Order::count());
    }
}
