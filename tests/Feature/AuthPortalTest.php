<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class AuthPortalTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function login(string $url, User $user, ?string $password = null)
    {
        return $this->post($url, ['email' => $user->email, 'password' => $password ?? $this->password]);
    }

    public function test_customer_bisa_masuk_lewat_portal_customer(): void
    {
        $user = $this->makeUser(Role::Customer);

        $this->login('/masuk', $user)->assertRedirect(route('customer.home'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Login', 'user_id' => $user->id]);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_provider_dan_admin_tidak_bisa_masuk_lewat_portal_customer(): void
    {
        $provider = $this->makeProvider();
        $admin = $this->makeUser(Role::Admin);

        $this->login('/masuk', $provider)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->login('/masuk', $admin)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_provider_masuk_lewat_portal_provider_saja(): void
    {
        $provider = $this->makeProvider();
        $customer = $this->makeUser(Role::Customer);

        $this->login('/provider/masuk', $customer)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->login('/provider/masuk', $provider)->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($provider);
    }

    public function test_admin_dan_superadmin_masuk_lewat_portal_admin_saja(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $dev = $this->makeUser(Role::Superadmin);

        $this->login('/provider/masuk', $admin)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->login('/admin/masuk', $admin)->assertRedirect(route('admin.dashboard'));
        $this->post('/keluar');
        $this->login('/admin/masuk', $dev)->assertRedirect(route('system.overview'));
        $this->assertAuthenticatedAs($dev);
    }

    public function test_pesan_salah_portal_sama_dengan_salah_password(): void
    {
        $provider = $this->makeProvider();

        $wrongPortal = $this->login('/masuk', $provider);
        $wrongPass = $this->login('/masuk', $provider, 'salah-total-123');

        $this->assertSame('Email atau password salah.', $this->firstError());
        $wrongPortal->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $wrongPass->assertSessionHasErrors(['email' => 'Email atau password salah.']);
    }

    public function test_akun_nonaktif_dan_provider_belum_terverifikasi_ditolak(): void
    {
        $inactive = $this->makeUser(Role::Customer, ['is_active' => false]);
        $pending = $this->makeProvider(status: VerificationStatus::Pending);

        $this->login('/masuk', $inactive)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->login('/provider/masuk', $pending)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_percobaan_login_dibatasi_lima_kali(): void
    {
        $user = $this->makeUser(Role::Customer);

        for ($i = 0; $i < 5; $i++) {
            $this->login('/masuk', $user, 'salah-total-123')->assertSessionHasErrors('email');
        }

        $this->login('/masuk', $user, 'salah-total-123');
        $this->assertStringContainsString('Terlalu banyak', (string) $this->firstError());

        // Saat terkunci, password yang benar pun ditolak.
        $this->login('/masuk', $user);
        $this->assertGuest();
    }

    public function test_logout_kembali_ke_pintu_masuk_role_masing_masing(): void
    {
        $customer = $this->makeUser(Role::Customer);
        $this->actingAs($customer)->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();

        $admin = $this->makeUser(Role::Admin);
        $this->actingAs($admin)->post('/keluar')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_user_yang_sudah_login_tidak_melihat_halaman_masuk(): void
    {
        $provider = $this->makeProvider();

        $this->actingAs($provider)->get('/masuk')->assertRedirect(route('provider.dashboard'));
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
