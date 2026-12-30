<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

/** SRS 17.2: pengujian otorisasi antar-role. */
class AccessControlTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tamu_diarahkan_ke_pintu_masuk_yang_sesuai(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/provider')->assertRedirect(route('provider.login'));
        $this->get('/akun')->assertRedirect(route('login'));
    }

    public function test_role_tidak_bisa_membuka_area_role_lain(): void
    {
        $customer = $this->makeUser(Role::Customer);
        $provider = $this->makeProvider();
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/provider')->assertForbidden();
        $this->actingAs($provider)->get('/admin')->assertForbidden();
        $this->actingAs($provider)->get('/akun')->assertForbidden();
        $this->actingAs($admin)->get('/provider')->assertForbidden();
        $this->actingAs($admin)->get('/akun')->assertForbidden();
    }

    public function test_role_yang_benar_bisa_masuk_areanya(): void
    {
        $this->actingAs($this->makeUser(Role::Customer))->get('/akun')->assertOk();
        $this->actingAs($this->makeProvider())->get('/provider')->assertOk();
        $this->actingAs($this->makeUser(Role::Admin))->get('/admin')->assertOk();
        $this->actingAs($this->makeUser(Role::Superadmin))->get('/sistem')->assertOk();
        foreach ([Role::Admin, Role::Superadmin] as $role) {
            $this->actingAs($this->makeUser($role))->get('/audit-log')->assertOk();
        }
    }

    /** SRS 17.2: Admin tidak boleh masuk area Superadmin, dan Superadmin tidak mengerjakan operasi bisnis. */
    public function test_admin_dan_superadmin_saling_terpisah(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $dev = $this->makeUser(Role::Superadmin);

        foreach (['/sistem', '/audit-log'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        foreach (['/sistem', '/sistem/pengguna', '/sistem/konfigurasi'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
            $this->actingAs($this->makeProvider())->get($url)->assertForbidden();
            $this->actingAs($this->makeUser(Role::Customer))->get($url)->assertForbidden();
        }
        foreach (['/admin', '/admin/pembayaran', '/admin/jasa', '/admin/provider', '/admin/kategori'] as $url) {
            $this->actingAs($dev)->get($url)->assertForbidden();
        }
        $this->actingAs($this->makeUser(Role::Customer))->get('/audit-log')->assertForbidden();
    }

    public function test_akun_yang_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan(): void
    {
        $provider = $this->makeProvider();
        $this->actingAs($provider);

        $provider->forceFill(['is_active' => false])->save();

        $this->get('/provider')->assertRedirect(route('provider.login'));
        $this->assertGuest();
    }
}
