<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch1Test extends TestCase
{
    use RefreshDatabase;

    private function provider(bool $active = true): ProviderProfile
    {
        $user = new User(['name' => 'Prov', 'email' => 'p'.uniqid().'@mingle.test', 'password' => 'secret-password-1']);
        $user->forceFill(['role' => Role::Provider, 'is_active' => $active])->save();

        $profile = new ProviderProfile(['display_name' => 'Prov']);
        $profile->forceFill([
            'user_id' => $user->id,
            'verification_status' => VerificationStatus::Approved,
        ])->save();

        return $profile;
    }

    private function service(ProviderProfile $p, ServiceStatus $status): Service
    {
        $cat = Category::firstOrCreate(['slug' => 'desain'], ['name' => 'Desain', 'is_active' => true]);
        $s = new Service(['category_id' => $cat->id, 'title' => 'Jasa Uji', 'description' => 'Deskripsi', 'price' => 25000]);
        $s->forceFill(['provider_id' => $p->id, 'status' => $status])->save();

        return $s;
    }

    public function test_role_tidak_bisa_diisi_lewat_mass_assignment(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@mingle.test', 'password' => 'secret-password-1', 'role' => 'admin', 'is_active' => false]);

        $this->assertSame(Role::Customer, $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_hanya_jasa_terbit_milik_provider_aktif_yang_tampil(): void
    {
        $p = $this->provider();
        $this->service($p, ServiceStatus::Published);
        $this->service($p, ServiceStatus::Pending);
        $this->service($p, ServiceStatus::Inactive);

        $this->assertSame(1, Service::published()->count());
    }

    public function test_jasa_hilang_dari_katalog_saat_provider_dinonaktifkan(): void
    {
        $p = $this->provider(active: false);
        $s = $this->service($p, ServiceStatus::Published);

        $this->assertSame(0, Service::published()->count());
        $this->assertFalse($s->isOrderable());
    }
}
