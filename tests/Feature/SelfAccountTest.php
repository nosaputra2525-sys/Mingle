<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class SelfAccountTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_saat_mengakses_pengaturan_akun(): void
    {
        $this->get('/pengaturan-akun')->assertRedirect(route('login'));
        $this->put('/pengaturan-akun/profil', ['name' => 'Baru'])->assertRedirect(route('login'));
        $this->put('/pengaturan-akun/password', [])->assertRedirect(route('login'));
    }

    public function test_customer_dapat_mengubah_profil_sendiri_tanpa_mass_assignment(): void
    {
        $customer = $this->makeUser(Role::Customer, ['name' => 'Alya Lama']);
        $originalEmail = $customer->email;

        $this->actingAs($customer)
            ->get('/pengaturan-akun')
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->actingAs($customer)
            ->put('/pengaturan-akun/profil', [
                'name' => 'Alya Baru',
                'phone' => '081234567890',
                'email' => 'hacked@mingle.test',
                'role' => 'superadmin',
                'is_active' => false,
            ])
            ->assertRedirect(route('account.settings'));

        $customer->refresh();
        $this->assertSame('Alya Baru', $customer->name);
        $this->assertSame('081234567890', $customer->phone);
        $this->assertSame($originalEmail, $customer->email);
        $this->assertSame(Role::Customer, $customer->role);
        $this->assertTrue($customer->is_active);
        $this->assertTrue(AuditLog::where('action', 'Ubah profil akun')->where('user_id', $customer->id)->exists());
    }

    public function test_semua_role_aktif_dapat_mengakses_pengaturan_akun_dan_mengubah_password(): void
    {
        $users = [
            $this->makeUser(Role::Customer),
            $this->makeProvider(),
            $this->makeUser(Role::Admin),
            $this->makeUser(Role::Superadmin),
        ];

        foreach ($users as $user) {
            $oldToken = $user->remember_token;

            $this->actingAs($user)
                ->get('/pengaturan-akun')
                ->assertOk();

            $this->actingAs($user)
                ->put('/pengaturan-akun/password', [
                    'current_password' => $this->password,
                    'password' => 'PasswordBaru123',
                    'password_confirmation' => 'PasswordBaru123',
                ])
                ->assertRedirect(route('account.settings'));

            $user->refresh();
            $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
            $this->assertNotSame($oldToken, $user->remember_token);
            $this->assertTrue(AuditLog::where('action', 'Ganti password')->where('user_id', $user->id)->exists());
        }
    }

    public function test_ganti_password_menolak_password_lama_salah_atau_password_sama(): void
    {
        $customer = $this->makeUser(Role::Customer);

        $this->actingAs($customer)
            ->from('/pengaturan-akun')
            ->put('/pengaturan-akun/password', [
                'current_password' => 'salah-12345',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect('/pengaturan-akun')
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer)
            ->from('/pengaturan-akun')
            ->put('/pengaturan-akun/password', [
                'current_password' => $this->password,
                'password' => $this->password,
                'password_confirmation' => $this->password,
            ])
            ->assertRedirect('/pengaturan-akun')
            ->assertSessionHasErrors('password');

        $customer->refresh();
        $this->assertTrue(Hash::check($this->password, $customer->password));
    }

    public function test_akun_nonaktif_atau_provider_belum_disetujui_ditolak_mengakses_pengaturan_akun(): void
    {
        $inactive = $this->makeUser(Role::Customer, ['is_active' => false]);
        $this->actingAs($inactive)
            ->get('/pengaturan-akun')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $pendingProvider = $this->makeProvider([], VerificationStatus::Pending);
        $this->actingAs($pendingProvider)
            ->get('/pengaturan-akun')
            ->assertRedirect(route('provider.login'));
        $this->assertGuest();
    }
}
