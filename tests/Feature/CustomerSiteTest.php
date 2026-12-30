<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceReport;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class CustomerSiteTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->provider = $this->makeProvider(['name' => 'Dinda Aulia']);
    }

    private function svc(string $title, int $price = 25000, ServiceStatus $status = ServiceStatus::Published, ?Category $cat = null)
    {
        $service = $this->makeService($this->provider->providerProfile, $status, $price, $title);
        if ($cat) {
            $service->forceFill(['category_id' => $cat->id])->save();
        }

        return $service;
    }

    private function place(Service $service, ?User $customer = null): Order
    {
        return app(OrderService::class)->create($service, $this->orderData(), $customer);
    }

    /* ---------- beranda dan katalog ---------- */

    public function test_beranda_hanya_menampilkan_jasa_terbit(): void
    {
        $this->svc('Desain Poster Kreatif');
        $this->svc('Jasa Masih Pending', status: ServiceStatus::Pending);
        $this->svc('Jasa Dinonaktifkan', status: ServiceStatus::Inactive);

        $this->get('/')->assertOk()
            ->assertSee('Desain Poster Kreatif')
            ->assertDontSee('Jasa Masih Pending')
            ->assertDontSee('Jasa Dinonaktifkan');
    }

    public function test_katalog_mencari_memfilter_dan_mengurutkan(): void
    {
        $other = Category::create(['name' => 'Pendidikan', 'slug' => 'edukasi', 'is_active' => true]);
        $this->svc('Desain Poster Kreatif', 25000);
        $this->svc('Les Privat Matematika', 50000, cat: $other);
        $this->svc('Desain Logo Premium', 450000);

        $this->get('/katalog?q=matematika')->assertSee('Les Privat Matematika')->assertDontSee('Desain Poster Kreatif');
        $this->get('/katalog?q=PREMIUM')->assertSee('Desain Logo Premium')->assertDontSee('Les Privat');
        $this->get('/katalog?kategori=edukasi')->assertSee('Les Privat Matematika')->assertDontSee('Desain Poster');
        $this->get('/katalog?harga=mahal')->assertSee('Desain Logo Premium')->assertDontSee('Desain Poster');
        $this->get('/katalog?harga=murah')->assertSee('Desain Poster')->assertDontSee('Desain Logo Premium');
        $this->get('/katalog?urut=termahal')->assertSeeInOrder(['Desain Logo Premium', 'Les Privat Matematika', 'Desain Poster Kreatif']);
        $this->get('/katalog?urut=termurah')->assertSeeInOrder(['Desain Poster Kreatif', 'Les Privat Matematika', 'Desain Logo Premium']);
    }

    public function test_filter_rating_memakai_ulasan_nyata(): void
    {
        $good = $this->svc('Jasa Berating Tinggi');
        $bad = $this->svc('Jasa Berating Rendah');
        $this->svc('Jasa Tanpa Ulasan');
        $admin = $this->makeUser(Role::Admin);

        foreach ([[$good, 5], [$bad, 3]] as [$service, $rating]) {
            $order = $this->place($service);
            app(PaymentService::class)->verify($order, $admin, 'QRIS', 'R-'.$order->id);
            $order->forceFill(['status' => OrderStatus::Selesai])->save();
            app(ReviewService::class)->create($order, $rating);
        }

        $this->get('/katalog?rating=4.5')->assertSee('Jasa Berating Tinggi')->assertDontSee('Jasa Berating Rendah')->assertDontSee('Jasa Tanpa Ulasan');
        $this->get('/katalog')->assertSee('Baru');
    }

    public function test_katalog_dipaginasi_sembilan_per_halaman(): void
    {
        foreach (range(1, 12) as $i) {
            $this->svc("Jasa Nomor {$i}", 10000 + $i);
        }

        $this->assertSame(9, count($this->get('/katalog?urut=termurah')->viewData('services')->items()));
        $this->assertSame(3, count($this->get('/katalog?urut=termurah&page=2')->viewData('services')->items()));
    }

    public function test_katalog_menyembunyikan_jasa_provider_nonaktif(): void
    {
        $this->svc('Jasa Provider Aktif');
        $inactive = $this->makeProvider(['is_active' => false]);
        $this->makeService($inactive->providerProfile, title: 'Jasa Provider Nonaktif');

        $this->get('/katalog')->assertSee('Jasa Provider Aktif')->assertDontSee('Jasa Provider Nonaktif');
    }

    public function test_input_pencarian_berbahaya_tidak_merusak_dan_judul_di_escape(): void
    {
        $this->svc('<script>alert(1)</script> Judul');
        $this->svc('Jasa Biasa');

        $this->get('/katalog')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $this->get('/katalog?q='.urlencode("' OR 1=1 --"))->assertOk()->assertDontSee('Jasa Biasa');
        $this->get('/katalog?q='.urlencode('%'))->assertOk()->assertDontSee('Jasa Biasa', false);
        $this->get('/katalog?harga=ngawur')->assertSessionHasErrors('harga');
    }

    /* ---------- detail jasa ---------- */

    public function test_detail_jasa_terbit_tampil_dan_yang_belum_terbit_404(): void
    {
        $ok = $this->svc('Desain Poster Kreatif');
        $pending = $this->svc('Belum Terbit', status: ServiceStatus::Pending);
        $inactive = $this->svc('Sudah Nonaktif', status: ServiceStatus::Inactive);

        $this->get("/jasa/{$ok->slug}")->assertOk()->assertSee('Desain Poster Kreatif')->assertSee('Dinda Aulia')->assertSee('Rp25.000')->assertSee('Laporkan layanan ini');
        $this->get("/jasa/{$pending->slug}")->assertNotFound();
        $this->get("/jasa/{$inactive->slug}")->assertNotFound();
        $this->get('/jasa/tidak-ada')->assertNotFound();
    }

    /* ---------- pemesanan tanpa akun ---------- */

    public function test_tamu_memesan_tanpa_login_dan_mendapat_kode(): void
    {
        $service = $this->svc('Desain Poster Kreatif', 25000);

        $this->get("/jasa/{$service->slug}/pesan")->assertOk()->assertSee('Form Pemesanan');

        $response = $this->post("/jasa/{$service->slug}/pesan", $this->orderData());
        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_code));

        $this->assertGuest();
        $this->assertNull($order->user_id);
        $this->followRedirects($response)->assertSee($order->order_code)->assertSee('Pesanan berhasil dibuat')->assertSee('Instruksi pembayaran')->assertSee('Rp25.000');
    }

    public function test_pesanan_ditolak_bila_data_salah_honeypot_terisi_atau_jasa_tidak_tersedia(): void
    {
        $service = $this->svc('Desain Poster Kreatif');
        $pending = $this->svc('Belum Terbit', status: ServiceStatus::Pending);

        $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['customer_email' => 'salah', 'job_details' => 'pendek']))->assertSessionHasErrors(['customer_email', 'job_details']);
        $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->post("/jasa/{$pending->slug}/pesan", $this->orderData())->assertNotFound();
        $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['price' => 1, 'status' => 'selesai']))->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(25000, Order::first()->price);
        $this->assertSame(OrderStatus::Menunggu, Order::first()->status);
    }

    public function test_customer_login_melihat_formulir_terisi_dan_pesanan_terhubung_ke_akun(): void
    {
        $service = $this->svc('Desain Poster Kreatif');
        $customer = $this->makeUser(Role::Customer, ['name' => 'Alya Akun', 'email' => 'alya.akun@mingle.test']);

        $this->actingAs($customer)->get("/jasa/{$service->slug}/pesan")->assertSee('Alya Akun')->assertSee('alya.akun@mingle.test');

        $this->actingAs($customer)->post("/jasa/{$service->slug}/pesan", $this->orderData());
        $this->assertSame($customer->id, Order::firstOrFail()->user_id);
    }

    public function test_pembuatan_pesanan_dibatasi_per_ip(): void
    {
        $service = $this->svc('Desain Poster Kreatif');

        foreach (range(1, 8) as $i) {
            $this->post("/jasa/{$service->slug}/pesan", $this->orderData(['customer_email' => 'bukan-email']));
        }

        $this->post("/jasa/{$service->slug}/pesan", $this->orderData())->assertStatus(429);
        $this->assertSame(0, Order::count());
    }

    /* ---------- pelacakan ---------- */

    public function test_lacak_dengan_kode_benar_menampilkan_pesanan_tanpa_data_kontak(): void
    {
        $order = $this->place($this->svc('Desain Poster Kreatif'));

        $this->get('/lacak')->assertOk();
        $this->post('/lacak', ['code' => strtolower($order->order_code)])->assertRedirect(route('orders.show', $order->order_code));
        $this->get("/pesanan/{$order->order_code}")->assertOk()->assertSee($order->order_code)->assertSee('Dinda Aulia')->assertSee('Belum dibayar')
            ->assertDontSee('alya.putri@mingle.test')->assertDontSee('0812-5550-2231');
    }

    public function test_tebakan_kode_lewat_form_maupun_url_langsung_dibatasi(): void
    {
        $order = $this->place($this->svc('Desain Poster Kreatif'));

        foreach (range(1, 4) as $i) {
            $this->post('/lacak', ['code' => 'MNG-AAAAA'.$i])->assertSessionHasErrors('code');
        }
        // Percobaan kelima lewat URL langsung ikut dihitung dan memicu kunci.
        $this->get('/pesanan/MNG-ZZZZZZ')->assertRedirect(route('track'));
        $this->get("/pesanan/{$order->order_code}")->assertRedirect(route('track'));

        $this->post('/lacak', ['code' => $order->order_code])->assertSessionHasErrors('code');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->getBag('default')->first('code'));
    }

    public function test_kode_berisi_karakter_aneh_tidak_menimbulkan_error_server(): void
    {
        $this->get('/pesanan/'.urlencode("MNG-1' OR '1'='1"))->assertNotFound();
        $this->post('/lacak', ['code' => "MNG-AAAAAA'; DROP TABLE orders;--"])->assertSessionHasErrors('code');
        $this->assertSame(0, Order::count());
    }

    public function test_customer_mengonfirmasi_transfer(): void
    {
        $order = $this->place($this->svc('Desain Poster Kreatif'));

        $this->post("/pesanan/{$order->order_code}/transfer")->assertRedirect(route('orders.show', $order->order_code));

        $this->assertNotNull($order->payment->fresh()->claimed_at);
        $this->get("/pesanan/{$order->order_code}")->assertSee('Menunggu verifikasi Admin');
    }

    public function test_konfirmasi_transfer_pada_pesanan_lunas_ditolak_dengan_pesan(): void
    {
        $order = $this->place($this->svc('Desain Poster Kreatif'));
        app(PaymentService::class)->verify($order, $this->makeUser(Role::Admin), 'Transfer Bank', 'X-1');

        $this->from('/lacak')->post("/pesanan/{$order->order_code}/transfer")->assertSessionHasErrors('business');
        $this->get("/pesanan/{$order->order_code}")->assertDontSee('Instruksi pembayaran')->assertSee('Lunas');
    }

    public function test_ulasan_hanya_setelah_selesai_dan_sekali_saja(): void
    {
        $order = $this->place($this->svc('Desain Poster Kreatif'));

        $this->get("/pesanan/{$order->order_code}")->assertDontSee('Beri ulasan');
        $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 5])->assertSessionHasErrors('business');

        $order->forceFill(['status' => OrderStatus::Selesai])->save();
        $this->get("/pesanan/{$order->order_code}")->assertSee('Beri ulasan');
        $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 9])->assertSessionHasErrors('rating');
        $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 5, 'comment' => 'Rapi dan cepat'])->assertSessionHasNoErrors();
        $this->post("/pesanan/{$order->order_code}/ulasan", ['rating' => 1])->assertSessionHasErrors('business');

        $this->assertSame(1, Review::count());
        $this->get("/jasa/{$order->service->slug}")->assertSee('Rapi dan cepat')->assertSee('Alya');
    }

    /* ---------- lapor layanan ---------- */

    public function test_laporan_layanan_dari_halaman_detail(): void
    {
        $service = $this->svc('Desain Poster Kreatif');
        $payload = ['reason' => 'Dugaan penipuan', 'description' => 'Deskripsi tidak sesuai kenyataan.', 'reporter_name' => ''];

        $this->post("/jasa/{$service->slug}/lapor", $payload)->assertRedirect(route('services.show', $service->slug))->assertSessionHas('status');
        $this->assertSame(1, ServiceReport::count());

        $this->post("/jasa/{$service->slug}/lapor", $payload)->assertSessionHasErrors('business');
        $this->post("/jasa/{$service->slug}/lapor", ['reason' => 'ngawur', 'description' => 'x'])->assertSessionHasErrors(['reason', 'description']);
        $this->post("/jasa/{$service->slug}/lapor", $payload + ['website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertSame(1, ServiceReport::count());
    }

    /* ---------- akun customer ---------- */

    public function test_halaman_akun_hanya_menampilkan_pesanan_milik_sendiri(): void
    {
        $service = $this->svc('Desain Poster Kreatif');
        $me = $this->makeUser(Role::Customer);
        $other = $this->makeUser(Role::Customer);
        $mine = $this->place($service, $me);
        $theirs = $this->place($service, $other);

        $this->get('/akun')->assertRedirect(route('login'));
        $this->actingAs($me)->get('/akun')->assertOk()->assertSee($mine->order_code)->assertDontSee($theirs->order_code)->assertSee('Pesan ulang');
        $this->actingAs($this->makeUser(Role::Customer, ['verified' => false]))->get('/akun')->assertRedirect(route('verification.notice'));
    }

    /* ---------- data demo ---------- */

    public function test_seeder_demo_menghasilkan_katalog_pesanan_dan_ulasan_yang_konsisten(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Service::published()->count());
        $this->assertSame(8, Order::count());
        $this->assertSame(5, Review::count());
        $alya = User::where('email', 'alya@mingle.test')->firstOrFail();
        $this->assertSame(4, $alya->orders()->count());
        $this->assertSame(1, \App\Models\Complaint::count());
        $this->assertSame(1, \App\Models\ServiceReport::count());
        $this->assertSame(1, \App\Models\ProviderProfile::where('verification_status', 'pending')->count());
        $this->assertSame(1, \App\Models\Payment::whereNotNull('claimed_at')->where('status', 'pending')->count());
        $this->assertSame(7, Order::whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value))->count());

        $this->get('/')->assertOk()->assertSee('Desain Poster Kreatif');
        $this->get('/katalog?rating=4.8')->assertOk();
        $this->actingAs($alya)->get('/akun')->assertOk()->assertSee('Pesan ulang');
    }
}
