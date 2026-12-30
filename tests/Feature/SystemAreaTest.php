<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SystemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class SystemAreaTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->dev = $this->makeUser(Role::Superadmin, ['name' => 'Reza Dev']);
    }

    private function as(): static
    {
        return $this->actingAs($this->dev);
    }

    public function test_ikhtisar_menampilkan_kesehatan_sistem_tanpa_membocorkan_rahasia(): void
    {
        $res = $this->as()->get('/sistem')->assertOk()->assertSee('Database')->assertSee('Mode debug')->assertSee('Matriks hak akses');

        $res->assertDontSee((string) config('app.key'))->assertDontSee((string) config('database.connections.mysql.password') ?: 'zzz-tidak-ada');
        $this->assertContainsEquals('Database', array_column($res->viewData('checks'), 'label'));
    }

    public function test_superadmin_mengubah_role_customer_dan_admin_dan_tercatat(): void
    {
        $customer = $this->makeUser(Role::Customer);

        $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'admin'])->assertSessionHasNoErrors();

        $this->assertSame(Role::Admin, $customer->fresh()->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Ubah role', 'user_id' => $this->dev->id, 'entity_id' => (string) $customer->id]);
        $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'dewa'])->assertSessionHasErrors('role');
    }

    public function test_role_provider_tidak_bisa_diberikan_atau_dicabut_lewat_perubahan_role(): void
    {
        $customer = $this->makeUser(Role::Customer);
        $provider = $this->makeProvider();

        $this->as()->post("/sistem/pengguna/{$customer->id}/role", ['role' => 'provider'])->assertSessionHasErrors('role');
        $this->as()->post("/sistem/pengguna/{$provider->id}/role", ['role' => 'admin'])->assertSessionHasErrors('business');
        $this->assertSame(Role::Provider, $provider->fresh()->role);
        $this->assertSame(Role::Customer, $customer->fresh()->role);
    }

    public function test_tidak_bisa_mengubah_role_sendiri_atau_menurunkan_superadmin_terakhir(): void
    {
        $this->as()->post("/sistem/pengguna/{$this->dev->id}/role", ['role' => 'customer'])->assertSessionHasErrors('business');
        $this->assertSame(Role::Superadmin, $this->dev->fresh()->role);

        $second = $this->makeUser(Role::Superadmin);
        $this->as()->post("/sistem/pengguna/{$second->id}/role", ['role' => 'customer'])->assertSessionHasNoErrors();
        $this->assertSame(Role::Customer, $second->fresh()->role);

        // Superadmin kedua sudah tidak ada: dev kini satu-satunya, jadi akun lain tidak bisa "dinaikkan lalu diturunkan" untuk mengunci dev.
        $this->assertSame(1, User::where('role', 'superadmin')->where('is_active', true)->count());
    }

    public function test_satu_satunya_admin_aktif_tidak_bisa_dinonaktifkan_atau_diturunkan(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->as()->post("/sistem/pengguna/{$admin->id}/aktif")->assertSessionHasErrors('business');
        $this->as()->post("/sistem/pengguna/{$admin->id}/role", ['role' => 'customer'])->assertSessionHasErrors('business');
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(Role::Admin, $admin->fresh()->role);

        $other = $this->makeUser(Role::Admin);
        $this->as()->post("/sistem/pengguna/{$admin->id}/aktif")->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->is_active);
        $this->as()->post("/sistem/pengguna/{$other->id}/aktif")->assertSessionHasErrors('business');
    }

    public function test_superadmin_tidak_bisa_menonaktifkan_dirinya_sendiri(): void
    {
        $this->as()->post("/sistem/pengguna/{$this->dev->id}/aktif")->assertSessionHasErrors('business');
        $this->assertTrue($this->dev->fresh()->is_active);
    }

    public function test_daftar_pengguna_bisa_dicari_dan_wildcard_di_escape(): void
    {
        $this->makeUser(Role::Customer, ['name' => 'Budi Customer', 'email' => 'budi@mingle.test']);
        $this->makeUser(Role::Customer, ['name' => 'Citra Customer', 'email' => 'citra@mingle.test']);

        $this->as()->get('/sistem/pengguna?q=budi')->assertSee('budi@mingle.test')->assertDontSee('citra@mingle.test');
        $this->as()->get('/sistem/pengguna?q='.urlencode('%'))->assertOk()->assertDontSee('budi@mingle.test');
        $this->as()->get('/sistem/pengguna?role=admin')->assertDontSee('budi@mingle.test');
        $this->as()->get('/sistem/pengguna?role=ngawur')->assertSessionHasErrors('role');
    }

    public function test_mode_pemeliharaan_memblokir_pesanan_baru_dan_tampil_di_situs(): void
    {
        $service = $this->makeService($this->makeProvider()->providerProfile);

        $this->as()->put('/sistem/konfigurasi', ['maintenance' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(SystemService::maintenance());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Ubah konfigurasi', 'user_id' => $this->dev->id]);

        $this->post('/keluar');
        $this->get('/')->assertSee('Pemeliharaan sistem');
        $this->get('/katalog')->assertOk();
        $this->from("/jasa/{$service->slug}/pesan")->post("/jasa/{$service->slug}/pesan", $this->orderData())->assertSessionHasErrors('business');
        $this->assertSame(0, Order::count());

        $this->as()->put('/sistem/konfigurasi', [])->assertSessionHasNoErrors();
        $this->assertFalse(SystemService::maintenance());
        $this->post('/keluar');
        $this->post("/jasa/{$service->slug}/pesan", $this->orderData())->assertRedirect();
        $this->assertSame(1, Order::count());
    }

    public function test_pemeliharaan_juga_dijaga_di_service_walau_antarmuka_dilewati(): void
    {
        $service = $this->makeService($this->makeProvider()->providerProfile);
        app(SystemService::class)->setMaintenance($this->dev, true);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(OrderService::class)->create($service, $this->orderData());
    }

    public function test_hanya_superadmin_aktif_yang_boleh_mengubah_konfigurasi(): void
    {
        foreach ([$this->makeUser(Role::Admin), $this->makeProvider(), $this->makeUser(Role::Customer)] as $who) {
            $this->actingAs($who)->put('/sistem/konfigurasi', ['maintenance' => 1])->assertForbidden();
        }
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(SystemService::class)->setMaintenance($this->makeUser(Role::Admin), true);
    }

    public function test_audit_log_terlihat_oleh_superadmin(): void
    {
        $this->post('/admin/masuk', ['email' => $this->dev->email, 'password' => $this->password]);

        $this->as()->get('/audit-log')->assertOk()->assertSee('Login')->assertSee('Reza Dev');
    }
}
