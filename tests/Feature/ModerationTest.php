<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ServiceModerationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

/** SRS 17.4: pengujian moderasi jasa. */
class ModerationTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $provider;

    private User $admin;

    private ServiceModerationService $mod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = $this->makeProvider();
        $this->admin = $this->makeUser(Role::Admin);
        $this->mod = app(ServiceModerationService::class);
    }

    private function payload(array $over = []): array
    {
        $cat = Category::firstOrCreate(['slug' => 'desain'], ['name' => 'Desain', 'is_active' => true]);

        return array_merge([
            'category_id' => $cat->id,
            'title' => 'Desain Logo untuk Usaha Kamu',
            'description' => 'Logo sederhana untuk usaha kecil, dua konsep awal lalu satu disempurnakan.',
            'unit' => 'logo',
            'price' => 75000,
            'estimated_days' => 4,
        ], $over);
    }

    public function test_jasa_baru_pending_dan_tidak_tampil_di_katalog(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());

        $this->assertSame(ServiceStatus::Pending, $service->status);
        $this->assertSame(0, Service::published()->count());
        $this->assertFalse($service->isOrderable());
    }

    public function test_status_tidak_bisa_dipalsukan_saat_pengajuan(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload(['status' => 'published', 'provider_id' => 999, 'deactivated_by_admin' => true]));

        $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
        $this->assertSame($this->provider->providerProfile->id, $service->provider_id);
    }

    public function test_provider_belum_terverifikasi_atau_nonaktif_tidak_bisa_mengajukan(): void
    {
        $pending = $this->makeProvider(status: VerificationStatus::Pending);
        $inactive = $this->makeProvider(['is_active' => false]);

        foreach ([$pending, $inactive, $this->makeUser(Role::Customer)] as $who) {
            try {
                $this->mod->submit($who, $this->payload());
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertSame(0, Service::count());
            }
        }
    }

    public function test_validasi_pengajuan(): void
    {
        foreach ([['title' => 'abc'], ['price' => 10], ['description' => 'terlalu pendek'], ['estimated_days' => 0], ['category_id' => 9999]] as $bad) {
            try {
                $this->mod->submit($this->provider, $this->payload($bad));
                $this->fail('Seharusnya gagal: '.json_encode($bad));
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(array_key_first($bad), $e->errors());
            }
        }
    }

    public function test_kategori_nonaktif_tidak_bisa_dipakai_dan_menyembunyikan_jasa(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());
        $this->mod->approve($service, $this->admin);
        $this->assertSame(1, Service::published()->count());

        $service->category->forceFill(['is_active' => false])->save();
        $this->assertSame(0, Service::published()->count());

        $this->expectException(ValidationException::class);
        $this->mod->submit($this->provider, $this->payload(['category_id' => $service->category_id]));
    }

    public function test_admin_menyetujui_dan_jasa_tampil(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());

        $this->mod->approve($service, $this->admin);

        $this->assertSame(ServiceStatus::Published, $service->fresh()->status);
        $this->assertSame($this->admin->id, $service->fresh()->moderated_by);
        $this->assertNotNull($service->fresh()->moderated_at);
        $this->assertTrue($service->fresh()->isOrderable());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Setujui layanan', 'entity_id' => (string) $service->id]);
    }

    public function test_hanya_admin_yang_boleh_memoderasi(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());

        foreach ([$this->provider, $this->makeUser(Role::Customer), $this->makeUser(Role::Admin, ['is_active' => false])] as $who) {
            try {
                $this->mod->approve($service, $who);
                $this->fail('Seharusnya ditolak untuk '.$who->role->value);
            } catch (AuthorizationException) {
                $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
            }
        }
    }

    public function test_kata_kunci_kebijakan_butuh_konfirmasi_admin(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload(['title' => 'Joki Absensi Kuliah', 'description' => 'Bantu tandatangan dan isi absen kuliah kalau kamu tidak bisa hadir.']));

        try {
            $this->mod->approve($service, $this->admin);
            $this->fail('Seharusnya butuh konfirmasi.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('joki', $e->getMessage());
            $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
        }

        $this->mod->reject($service, $this->admin, 'Joki absensi dilarang kebijakan MINGLE.');
        $this->assertSame(ServiceStatus::Rejected, $service->fresh()->status);
        $this->assertSame(0, Service::published()->count());
    }

    public function test_alasan_wajib_untuk_tolak_perbaikan_dan_nonaktifkan(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());

        foreach ([fn () => $this->mod->reject($service, $this->admin, 'singkat'), fn () => $this->mod->requestRevision($service, $this->admin, '')] as $call) {
            try {
                $call();
                $this->fail('Alasan wajib.');
            } catch (BusinessRuleException) {
                $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
            }
        }
    }

    public function test_perbaikan_lalu_ajukan_ulang_lalu_disetujui(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());

        $this->mod->requestRevision($service, $this->admin, 'Tambahkan contoh portofolio dan jumlah revisi.');
        $this->assertSame(ServiceStatus::Revision, $service->fresh()->status);
        $this->assertSame('Tambahkan contoh portofolio dan jumlah revisi.', $service->fresh()->rejection_reason);
        $this->assertSame(0, Service::published()->count());

        $this->mod->update($service->fresh(), $this->provider, $this->payload(['description' => 'Logo sederhana, dua konsep awal, tiga kali revisi, contoh portofolio terlampir.']));
        $this->mod->resubmit($service->fresh(), $this->provider);
        $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);

        $this->mod->approve($service->fresh(), $this->admin);
        $this->assertSame(1, Service::published()->count());
        $this->assertNull($service->fresh()->rejection_reason);
    }

    public function test_jasa_ditolak_tidak_bisa_diedit_atau_diajukan_ulang(): void
    {
        $service = $this->mod->submit($this->provider, $this->payload());
        $this->mod->reject($service, $this->admin, 'Melanggar kebijakan layanan MINGLE.');

        foreach ([fn () => $this->mod->update($service->fresh(), $this->provider, $this->payload()), fn () => $this->mod->resubmit($service->fresh(), $this->provider)] as $call) {
            try {
                $call();
                $this->fail('Seharusnya ditolak.');
            } catch (BusinessRuleException) {
            }
        }
        $this->assertSame(ServiceStatus::Rejected, $service->fresh()->status);
    }

    public function test_admin_menonaktifkan_jasa_terbit_dan_provider_tidak_bisa_mengaktifkan_sendiri(): void
    {
        $service = $this->makeService($this->provider->providerProfile);

        $this->mod->deactivate($service, $this->admin, 'Terbukti menyesatkan pelanggan.');

        $fresh = $service->fresh();
        $this->assertSame(ServiceStatus::Inactive, $fresh->status);
        $this->assertTrue($fresh->deactivated_by_admin);
        $this->assertFalse($fresh->isOrderable());
        $this->assertNotNull($fresh->moderated_at);

        try {
            app(OrderService::class)->create($fresh, $this->orderData());
            $this->fail('Jasa nonaktif tidak boleh bisa dipesan lewat akses langsung.');
        } catch (BusinessRuleException) {
        }
        try {
            $this->mod->toggleByProvider($fresh, $this->provider);
            $this->fail('Provider tidak boleh mengaktifkan jasa yang dinonaktifkan Admin.');
        } catch (BusinessRuleException) {
        }

        $this->mod->reactivate($fresh, $this->admin);
        $this->assertTrue($service->fresh()->isOrderable());
        $this->assertFalse($service->fresh()->deactivated_by_admin);
    }

    public function test_provider_bisa_menonaktifkan_dan_mengaktifkan_jasanya_sendiri(): void
    {
        $service = $this->makeService($this->provider->providerProfile);

        $this->mod->toggleByProvider($service, $this->provider);
        $this->assertSame(ServiceStatus::Inactive, $service->fresh()->status);
        $this->mod->toggleByProvider($service->fresh(), $this->provider);
        $this->assertSame(ServiceStatus::Published, $service->fresh()->status);
    }

    public function test_ubah_judul_jasa_terbit_kembali_ke_moderasi_tetapi_ubah_harga_tidak(): void
    {
        $service = $this->makeService($this->provider->providerProfile);

        $this->mod->update($service, $this->provider, $this->payload(['category_id' => $service->category_id, 'title' => $service->title, 'description' => $service->description, 'price' => 99000]));
        $this->assertSame(ServiceStatus::Published, $service->fresh()->status);
        $this->assertSame(99000, $service->fresh()->price);

        $this->mod->update($service->fresh(), $this->provider, $this->payload(['category_id' => $service->category_id, 'title' => 'Judul Baru yang Berbeda']));
        $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
        $this->assertSame(0, Service::published()->count());
    }

    public function test_provider_tidak_bisa_mengubah_atau_mengarsipkan_jasa_provider_lain(): void
    {
        $service = $this->makeService($this->provider->providerProfile);
        $other = $this->makeProvider();

        foreach ([fn () => $this->mod->update($service, $other, $this->payload()), fn () => $this->mod->toggleByProvider($service, $other), fn () => $this->mod->archive($service, $other)] as $call) {
            try {
                $call();
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
            }
        }
        $this->assertSame(ServiceStatus::Published, $service->fresh()->status);
    }

    public function test_arsip_diblokir_selama_ada_pesanan_berjalan(): void
    {
        $service = $this->makeService($this->provider->providerProfile);
        $order = app(OrderService::class)->create($service, $this->orderData());

        try {
            $this->mod->archive($service, $this->provider);
            $this->fail('Seharusnya diblokir.');
        } catch (BusinessRuleException) {
        }

        $order->forceFill(['status' => OrderStatus::Selesai])->save();
        $this->mod->archive($service->fresh(), $this->provider);
        $this->assertSame(ServiceStatus::Archived, $service->fresh()->status);
    }
}
