<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\Category;
use App\Models\Commission;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use App\Services\ServiceModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class ProviderAreaTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $me;

    private User $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->me = $this->makeProvider(['name' => 'Aditya Pratama']);
        $this->other = $this->makeProvider(['name' => 'Provider Lain']);
        $this->admin = $this->makeUser(Role::Admin);
    }

    private function order(User $provider, int $price = 100000, bool $paid = true, ?string $title = null): Order
    {
        $service = $this->makeService($provider->providerProfile, price: $price, title: $title ?? 'Jasa '.uniqid());
        $order = app(OrderService::class)->create($service, $this->orderData());
        if ($paid) {
            app(PaymentService::class)->verify($order, $this->admin, 'Transfer Bank', 'REF-'.$order->id);
        }

        return $order;
    }

    private function finish(Order $order, User $provider): Order
    {
        $flow = app(OrderStatusService::class);
        foreach ([OrderStatus::Diterima, OrderStatus::Dikerjakan, OrderStatus::Selesai] as $to) {
            $order = $flow->transition($order, $to, $provider);
        }

        return $order;
    }

    /* ---------- dashboard ---------- */

    public function test_dashboard_menghitung_pesanan_pendapatan_dan_rating_dengan_benar(): void
    {
        $done = $this->finish($this->order($this->me, 100000), $this->me);
        app(ReviewService::class)->create($done, 5, 'Mantap');
        $this->order($this->me, 50000);                 // lunas, menunggu diterima
        $this->order($this->me, 25000, paid: false);    // menunggu pembayaran
        $rejected = $this->order($this->me, 200000);    // lunas lalu ditolak: komisi void
        app(OrderStatusService::class)->transition($rejected, OrderStatus::Ditolak, $this->me, 'Jadwal penuh pada tanggal itu');
        $this->order($this->other, 999000);             // milik provider lain: tidak boleh ikut

        $response = $this->actingAs($this->me)->get('/provider')->assertOk();

        $this->assertSame(2, $response->viewData('activeOrders'), 'dua pesanan masih menunggu');
        $this->assertSame(1, $response->viewData('readyToAccept'));
        $this->assertSame(1, $response->viewData('awaitingPayment'));
        $this->assertSame(1, $response->viewData('completed'));
        $this->assertSame(97000 + 48500, $response->viewData('netTotal'), 'komisi void dari pesanan ditolak tidak dihitung');
        $this->assertSame(5.0, $response->viewData('rating'));
        $response->assertSee('Rp145.500')->assertDontSee('999.000');
    }

    /* ---------- IDOR: milik provider lain selalu 404 ---------- */

    public function test_provider_tidak_bisa_menyentuh_pesanan_jasa_dan_portofolio_provider_lain(): void
    {
        $theirOrder = $this->order($this->other);
        $theirService = $theirOrder->service;
        $item = new \App\Models\PortfolioItem(['title' => 'Karya orang lain']);
        $item->forceFill(['provider_id' => $this->other->providerProfile->id])->save();

        $me = $this->actingAs($this->me);
        $me->get("/provider/pesanan/{$theirOrder->order_code}")->assertNotFound();
        $me->post("/provider/pesanan/{$theirOrder->order_code}/status", ['to' => 'diterima'])->assertNotFound();
        $me->get("/provider/jasa/{$theirService->id}/ubah")->assertNotFound();
        $me->put("/provider/jasa/{$theirService->id}", ['title' => 'Dibajak'])->assertNotFound();
        $me->post("/provider/jasa/{$theirService->id}/aktif")->assertNotFound();
        $me->post("/provider/jasa/{$theirService->id}/arsip")->assertNotFound();
        $me->post("/provider/portofolio/{$item->id}/arsip")->assertNotFound();
        $me->post("/provider/portofolio/{$item->id}/urutan", ['arah' => 'up'])->assertNotFound();

        $this->assertSame(OrderStatus::Menunggu, $theirOrder->fresh()->status);
        $this->assertSame(ServiceStatus::Published, $theirService->fresh()->status);
        $this->assertNull($item->fresh()->archived_at);
    }

    public function test_area_provider_tertutup_untuk_tamu_customer_dan_admin(): void
    {
        $urls = ['/provider', '/provider/profil', '/provider/jasa', '/provider/jasa/buat', '/provider/pesanan', '/provider/pendapatan', '/provider/portofolio'];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('provider.login'));
        }
        foreach ([$this->makeUser(Role::Customer), $this->admin] as $who) {
            foreach ($urls as $url) {
                $this->actingAs($who)->get($url)->assertForbidden();
            }
        }
    }

    /* ---------- jasa ---------- */

    private function servicePayload(array $over = []): array
    {
        $cat = Category::firstOrCreate(['slug' => 'desain'], ['name' => 'Desain', 'is_active' => true]);

        return array_merge(['category_id' => $cat->id, 'title' => 'Desain Merchandise Kaos', 'unit' => 'desain', 'price' => 200000, 'estimated_days' => 5, 'description' => 'Desain kaos angkatan atau himpunan lengkap dengan mockup depan dan belakang.'], $over);
    }

    public function test_mengajukan_jasa_baru_masuk_moderasi_dan_tidak_tampil_di_katalog(): void
    {
        $this->actingAs($this->me)->post('/provider/jasa', $this->servicePayload())->assertRedirect(route('provider.services.index'));

        $service = Service::where('title', 'Desain Merchandise Kaos')->firstOrFail();
        $this->assertSame(ServiceStatus::Pending, $service->status);
        $this->assertSame($this->me->providerProfile->id, $service->provider_id);
        $this->get('/katalog')->assertDontSee('Desain Merchandise Kaos');
        $this->actingAs($this->me)->get('/provider/jasa')->assertSee('Desain Merchandise Kaos')->assertSee('Menunggu moderasi');
    }

    public function test_pengajuan_jasa_tidak_bisa_memalsukan_status_atau_pemilik(): void
    {
        $this->actingAs($this->me)->post('/provider/jasa', $this->servicePayload(['status' => 'published', 'provider_id' => $this->other->providerProfile->id]));

        $service = Service::firstOrFail();
        $this->assertSame(ServiceStatus::Pending, $service->status);
        $this->assertSame($this->me->providerProfile->id, $service->provider_id);
    }

    public function test_validasi_form_jasa(): void
    {
        $this->actingAs($this->me)->post('/provider/jasa', $this->servicePayload(['title' => 'ab', 'price' => 5, 'description' => 'pendek']))
            ->assertSessionHasErrors(['title', 'price', 'description']);
        $this->assertSame(0, Service::count());
    }

    public function test_ubah_judul_jasa_terbit_kembali_ke_moderasi(): void
    {
        $service = $this->makeService($this->me->providerProfile);

        $this->actingAs($this->me)->put("/provider/jasa/{$service->id}", $this->servicePayload(['category_id' => $service->category_id, 'title' => 'Judul yang Sama Sekali Baru']))
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
        $this->get('/katalog')->assertDontSee('Judul yang Sama Sekali Baru');
    }

    public function test_jasa_yang_dinonaktifkan_admin_tidak_punya_tombol_aktifkan_dan_catatan_tampil(): void
    {
        $service = $this->makeService($this->me->providerProfile, title: 'Jasa Bermasalah');
        app(ServiceModerationService::class)->deactivate($service, $this->admin, 'Terbukti menyesatkan pelanggan.');

        $this->actingAs($this->me)->get('/provider/jasa')->assertSee('Terbukti menyesatkan pelanggan.')->assertDontSee('>Aktifkan<', false);
        $this->actingAs($this->me)->post("/provider/jasa/{$service->id}/aktif")->assertSessionHasErrors('business');
        $this->assertSame(ServiceStatus::Inactive, $service->fresh()->status);
    }

    public function test_jasa_perlu_perbaikan_bisa_diajukan_ulang(): void
    {
        $service = app(ServiceModerationService::class)->submit($this->me, $this->servicePayload());
        app(ServiceModerationService::class)->requestRevision($service, $this->admin, 'Tambahkan contoh portofolio dan revisi.');

        $this->actingAs($this->me)->get('/provider/jasa')->assertSee('Perlu perbaikan')->assertSee('Ajukan ulang');
        $this->actingAs($this->me)->post("/provider/jasa/{$service->id}/ajukan-ulang")->assertSessionHas('status');
        $this->assertSame(ServiceStatus::Pending, $service->fresh()->status);
    }

    public function test_arsip_jasa_diblokir_selama_ada_pesanan_berjalan(): void
    {
        $order = $this->order($this->me);

        $this->actingAs($this->me)->post("/provider/jasa/{$order->service_id}/arsip")->assertSessionHasErrors('business');
        $this->assertSame(ServiceStatus::Published, $order->service->fresh()->status);
    }

    /* ---------- pesanan ---------- */

    public function test_daftar_pesanan_hanya_milik_sendiri_dan_bisa_difilter(): void
    {
        $mine = $this->order($this->me);
        $done = $this->finish($this->order($this->me), $this->me);
        $theirs = $this->order($this->other);

        $this->actingAs($this->me)->get('/provider/pesanan')->assertOk()->assertSee($mine->order_code)->assertSee($done->order_code)->assertDontSee($theirs->order_code);
        $this->actingAs($this->me)->get('/provider/pesanan?status=selesai')->assertSee($done->order_code)->assertDontSee($mine->order_code);
        $this->actingAs($this->me)->get('/provider/pesanan?status=ngawur')->assertSessionHasErrors('status');
    }

    public function test_detail_pesanan_menampilkan_kontak_customer_hanya_kepada_provider_pemilik(): void
    {
        $order = $this->order($this->me);

        $this->actingAs($this->me)->get("/provider/pesanan/{$order->order_code}")->assertOk()
            ->assertSee('Alya Putri')->assertSee('0812-5550-2231')->assertSee('alya.putri@mingle.test')->assertSee('https://wa.me/6281255502231', false);
        $this->actingAs($this->other)->get("/provider/pesanan/{$order->order_code}")->assertNotFound();
    }

    public function test_pesanan_belum_dibayar_tidak_bisa_diterima_dan_ada_penjelasan(): void
    {
        $order = $this->order($this->me, paid: false);

        $this->actingAs($this->me)->get("/provider/pesanan/{$order->order_code}")->assertSee('Menunggu Admin memverifikasi pembayaran');
        $this->actingAs($this->me)->post("/provider/pesanan/{$order->order_code}/status", ['to' => 'diterima'])->assertSessionHasErrors('business');
        $this->assertSame(OrderStatus::Menunggu, $order->fresh()->status);
    }

    public function test_alur_status_lewat_antarmuka_dan_penolakan_wajib_beralasan(): void
    {
        $order = $this->order($this->me);
        $me = $this->actingAs($this->me);

        foreach (['diterima', 'dikerjakan', 'selesai'] as $to) {
            $me->post("/provider/pesanan/{$order->order_code}/status", ['to' => $to])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        $second = $this->order($this->me);
        $me->post("/provider/pesanan/{$second->order_code}/status", ['to' => 'ditolak', 'note' => ''])->assertSessionHasErrors('business');
        $me->post("/provider/pesanan/{$second->order_code}/status", ['to' => 'ditolak', 'note' => 'Jadwal penuh pada tanggal itu'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Ditolak, $second->fresh()->status);

        $third = $this->order($this->me);
        $me->post("/provider/pesanan/{$third->order_code}/status", ['to' => 'dibatalkan'])->assertSessionHasErrors('to');
    }

    /* ---------- pendapatan ---------- */

    public function test_pendapatan_menghitung_komisi_periode_dan_mengabaikan_komisi_void(): void
    {
        $recent = $this->order($this->me, 100000);
        $old = $this->order($this->me, 50000);
        Commission::where('order_id', $old->id)->update(['recorded_at' => now()->subDays(100)]);
        $void = $this->order($this->me, 400000);
        app(OrderStatusService::class)->transition($void, OrderStatus::Ditolak, $this->me, 'Tidak sanggup mengerjakan');

        $r30 = $this->actingAs($this->me)->get('/provider/pendapatan')->assertOk();
        $this->assertSame(['gross' => 100000, 'commission' => 3000, 'net' => 97000], array_intersect_key($r30->viewData('summary'), array_flip(['gross', 'commission', 'net'])));

        $all = $this->actingAs($this->me)->get('/provider/pendapatan?periode=semua');
        $this->assertSame(150000, $all->viewData('summary')['gross']);
        $this->assertSame(4500, $all->viewData('summary')['commission']);
        $this->actingAs($this->me)->get('/provider/pendapatan?periode=ngawur')->assertSessionHasErrors('periode');
    }

    public function test_unduh_csv_benar_dan_aman_dari_injeksi_rumus(): void
    {
        $this->order($this->me, 100000, title: '=HYPERLINK("http://jahat.example","klik")');

        $response = $this->actingAs($this->me)->get('/provider/pendapatan?periode=semua&unduh=csv');

        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Kode,Jasa,"Tanggal lunas",Harga,Komisi,"Pendapatan bersih"', $csv);
        $this->assertStringContainsString("\"'=HYPERLINK", $csv, 'sel berawalan = harus diberi tanda petik');
        $this->assertStringContainsString(',100000,3000,97000', $csv);
    }

    /* ---------- profil ---------- */

    public function test_profil_diperbarui_dan_keahlian_dirapikan(): void
    {
        $this->actingAs($this->me)->put('/provider/profil', [
            'display_name' => 'Aditya P.', 'bio' => 'Mahasiswa DKV.', 'skills' => ' Logo, Branding , logo,,<b>Poster</b>, a,b,c,d,e,f,g ',
            'university' => 'ITB', 'nim' => '13221045', 'contact' => '@aditya',
        ])->assertRedirect(route('provider.profile'));

        $p = $this->me->providerProfile->fresh();
        $this->assertSame('Aditya P.', $p->display_name);
        $this->assertSame(['Logo', 'Branding', 'logo', 'Poster', 'a', 'b', 'c', 'd'], $p->skills);
    }

    public function test_tipe_dan_status_verifikasi_tidak_bisa_diubah_lewat_profil(): void
    {
        $this->actingAs($this->me)->put('/provider/profil', ['display_name' => 'Aditya P.', 'provider_type' => 'non_student', 'verification_status' => 'rejected', 'user_id' => $this->other->id]);

        $p = $this->me->providerProfile->fresh();
        $this->assertSame('approved', $p->verification_status->value);
        $this->assertSame('student', $p->provider_type->value);
        $this->assertSame($this->me->id, $p->user_id);
        $this->actingAs($this->me)->put('/provider/profil', ['display_name' => 'ab'])->assertSessionHasErrors('display_name');
    }

    public function test_halaman_profil_dan_halaman_jasa_publik_tidak_membocorkan_nim_dan_kontak(): void
    {
        $this->me->providerProfile->forceFill(['nim' => '13221045', 'contact' => '0812-RAHASIA'])->save();
        $service = $this->makeService($this->me->providerProfile);

        $this->get("/jasa/{$service->slug}")->assertOk()->assertDontSee('13221045')->assertDontSee('0812-RAHASIA');
    }
}
