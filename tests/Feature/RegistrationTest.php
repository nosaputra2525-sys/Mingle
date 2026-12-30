<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Alya Putri',
            'email' => 'Alya.Baru@Mingle.Test',
            'password' => 'sandi-rahasia-123',
            'password_confirmation' => 'sandi-rahasia-123',
        ], $over);
    }

    public function test_pendaftaran_selalu_membuat_customer_walau_role_dikirim_paksa(): void
    {
        Notification::fake();

        $this->post('/daftar', $this->payload(['role' => 'admin', 'is_active' => 0]))
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'alya.baru@mingle.test')->firstOrFail();
        $this->assertSame(Role::Customer, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_password_lemah_dan_email_ganda_ditolak(): void
    {
        $this->post('/daftar', $this->payload(['password' => 'pendek1', 'password_confirmation' => 'pendek1']))
            ->assertSessionHasErrors('password');
        $this->post('/daftar', $this->payload(['password' => 'hanyahurufsaja', 'password_confirmation' => 'hanyahurufsaja']))
            ->assertSessionHasErrors('password');

        $this->makeUser(Role::Customer, ['email' => 'alya.baru@mingle.test']);
        $this->post('/daftar', $this->payload())->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'alya.baru@mingle.test')->count());
    }

    public function test_customer_belum_verifikasi_diarahkan_ke_halaman_verifikasi(): void
    {
        $user = $this->makeUser(Role::Customer, ['verified' => false]);

        $this->actingAs($user)->get('/akun')->assertRedirect(route('verification.notice'));
    }

    public function test_pesanan_tamu_baru_terhubung_setelah_email_diverifikasi(): void
    {
        $provider = $this->makeProvider();
        $mine = $this->makeOrder($provider->providerProfile, 'alya.baru@mingle.test');
        $others = $this->makeOrder($provider->providerProfile, 'orang.lain@mingle.test');

        $user = $this->makeUser(Role::Customer, ['email' => 'alya.baru@mingle.test', 'verified' => false]);
        $this->assertNull($mine->fresh()->user_id, 'Belum boleh terhubung sebelum verifikasi.');

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->actingAs($user)->get($url)->assertRedirect(route('customer.home'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame($user->id, $mine->fresh()->user_id);
        $this->assertNull($others->fresh()->user_id);
    }

    public function test_tautan_verifikasi_milik_user_lain_ditolak(): void
    {
        $victim = $this->makeUser(Role::Customer, ['verified' => false]);
        $attacker = $this->makeUser(Role::Customer, ['verified' => false]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $victim->getKey(),
            'hash' => sha1($victim->getEmailForVerification()),
        ]);

        $this->actingAs($attacker)->get($url)->assertForbidden();
        $this->assertNull($victim->fresh()->email_verified_at);
    }

    public function test_lupa_password_tidak_membocorkan_keberadaan_email(): void
    {
        Notification::fake();
        $user = $this->makeUser(Role::Customer);

        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');
        $first = session('status');

        $this->post('/lupa-password', ['email' => 'tidak.ada@mingle.test'])->assertSessionHas('status');

        $this->assertSame($first, session('status'));
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_reset_password_dengan_token_valid_mengganti_password(): void
    {
        $user = $this->makeUser(Role::Provider, ['email' => 'prov.reset@mingle.test']);
        $token = Password::createToken($user);

        $this->post('/atur-ulang-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-456',
            'password_confirmation' => 'password-baru-456',
        ])->assertRedirect(route('provider.login'));

        $this->assertTrue(Hash::check('password-baru-456', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Reset password', 'user_id' => $user->id]);
    }

    public function test_reset_password_dengan_token_salah_ditolak(): void
    {
        $user = $this->makeUser(Role::Customer);

        $this->post('/atur-ulang-password', [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'password-baru-456',
            'password_confirmation' => 'password-baru-456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check($this->password, $user->fresh()->password));
    }
}
