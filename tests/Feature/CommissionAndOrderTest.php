<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Services\CommissionCalculator;
use App\Services\OrderCodeGenerator;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class CommissionAndOrderTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    public function test_komisi_tiga_persen_sesuai_contoh_srs(): void
    {
        $this->assertSame(['rate' => '0.0300', 'commission' => 3000, 'net' => 97000], CommissionCalculator::for(100000));
        $this->assertSame(750, CommissionCalculator::for(25000)['commission']);
        $this->assertSame(2, CommissionCalculator::for(50)['commission'], 'pembulatan setengah ke atas');
    }

    public function test_komisi_ditambah_pendapatan_provider_selalu_sama_dengan_harga(): void
    {
        foreach ([1000, 1234, 15000, 333333, 450001, 99999999] as $price) {
            $c = CommissionCalculator::for($price);
            $this->assertSame($price, $c['commission'] + $c['net']);
        }
    }

    public function test_kode_pesanan_acak_dan_berformat_benar(): void
    {
        $codes = array_map(fn () => OrderCodeGenerator::make(), range(1, 200));

        $this->assertCount(200, array_unique($codes));
        foreach ($codes as $c) {
            $this->assertTrue(OrderCodeGenerator::isValid($c), $c);
            $this->assertSame(20, strlen($c));
        }
        $this->assertFalse(OrderCodeGenerator::isValid('MNG-0O1ILL'));
        $this->assertFalse(OrderCodeGenerator::isValid("MNG-ABCDEF' OR 1=1"));
    }

    public function test_order_menyimpan_snapshot_dan_data_awal(): void
    {
        $profile = $this->makeProvider()->providerProfile;
        $service = $this->makeService($profile, price: 450000);

        $order = app(OrderService::class)->create($service, $this->orderData());

        $this->assertTrue(OrderCodeGenerator::isValid($order->order_code));
        $this->assertSame(450000, $order->price);
        $this->assertSame($service->title, $order->service_title);
        $this->assertSame($profile->id, $order->provider_id);
        $this->assertSame(OrderStatus::Menunggu, $order->status);
        $this->assertSame('alya.putri@mingle.test', $order->customer_email);
        $this->assertNull($order->user_id);
        $this->assertSame(PaymentStatus::Pending, $order->payment->status);
        $this->assertSame(450000, $order->payment->amount);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'status' => 'menunggu']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Buat pesanan', 'entity_id' => $order->order_code]);
    }

    public function test_harga_status_dan_provider_tidak_bisa_dipalsukan_lewat_input(): void
    {
        $profile = $this->makeProvider()->providerProfile;
        $other = $this->makeProvider()->providerProfile;
        $service = $this->makeService($profile, price: 25000);

        $order = app(OrderService::class)->create($service, $this->orderData([
            'price' => 1, 'status' => 'selesai', 'provider_id' => $other->id, 'user_id' => 999, 'order_code' => 'MNG-AAAAAA', 'service_title' => 'Gratis',
        ]));

        $this->assertSame(25000, $order->price);
        $this->assertSame(OrderStatus::Menunggu, $order->status);
        $this->assertSame($profile->id, $order->provider_id);
        $this->assertNull($order->user_id);
        $this->assertNotSame('MNG-AAAAAA', $order->order_code);
        $this->assertNotSame('Gratis', $order->service_title);
    }

    public function test_perubahan_harga_jasa_tidak_mengubah_pesanan_lama(): void
    {
        $profile = $this->makeProvider()->providerProfile;
        $service = $this->makeService($profile, price: 25000);
        $order = app(OrderService::class)->create($service, $this->orderData());

        $service->forceFill(['price' => 90000])->save();

        $this->assertSame(25000, $order->fresh()->price);
    }

    public function test_jasa_yang_tidak_tersedia_tidak_bisa_dipesan(): void
    {
        $profile = $this->makeProvider()->providerProfile;

        foreach ([ServiceStatus::Pending, ServiceStatus::Revision, ServiceStatus::Rejected, ServiceStatus::Inactive, ServiceStatus::Archived] as $status) {
            $service = $this->makeService($profile, $status);
            try {
                app(OrderService::class)->create($service, $this->orderData());
                $this->fail("Jasa {$status->value} seharusnya tidak bisa dipesan.");
            } catch (BusinessRuleException) {
                $this->assertSame(0, Order::count());
            }
        }
    }

    public function test_jasa_milik_provider_nonaktif_tidak_bisa_dipesan(): void
    {
        $user = $this->makeProvider(['is_active' => false]);
        $service = $this->makeService($user->providerProfile);

        $this->expectException(BusinessRuleException::class);
        app(OrderService::class)->create($service, $this->orderData());
    }

    public function test_validasi_input_pesanan(): void
    {
        $service = $this->makeService($this->makeProvider()->providerProfile);

        foreach ([
            ['customer_name' => 'Al'],
            ['customer_contact' => 'abc'],
            ['customer_email' => 'bukan-email'],
            ['job_details' => 'pendek'],
            ['deadline' => now()->subDay()->toDateString()],
        ] as $bad) {
            try {
                app(OrderService::class)->create($service, $this->orderData($bad));
                $this->fail('Seharusnya gagal validasi: '.json_encode($bad));
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(array_key_first($bad), $e->errors());
            }
        }
        $this->assertSame(0, Order::count());
    }

    public function test_input_berbahaya_disimpan_apa_adanya_tanpa_merusak_query(): void
    {
        $service = $this->makeService($this->makeProvider()->providerProfile);
        $evil = "Budi'); DROP TABLE orders;-- <script>alert(1)</script>";

        $order = app(OrderService::class)->create($service, $this->orderData(['customer_name' => $evil]));

        $this->assertSame($evil, $order->fresh()->customer_name);
        $this->assertSame(1, Order::count());
    }

    public function test_customer_login_terverifikasi_terhubung_ke_pesanan_dan_yang_belum_verifikasi_tidak(): void
    {
        $service = $this->makeService($this->makeProvider()->providerProfile);
        $verified = $this->makeUser(Role::Customer);
        $unverified = $this->makeUser(Role::Customer, ['verified' => false]);

        $a = app(OrderService::class)->create($service, $this->orderData(), $verified);
        $b = app(OrderService::class)->create($service, $this->orderData(), $unverified);

        $this->assertSame($verified->id, $a->user_id);
        $this->assertNull($b->user_id);
    }
}
