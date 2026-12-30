<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\Commission;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class PaymentAndStatusTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    private User $provider;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = $this->makeProvider();
        $this->admin = $this->makeUser(Role::Admin);
    }

    private function newOrder(int $price = 450000, ?User $provider = null): Order
    {
        $service = $this->makeService(($provider ?? $this->provider)->providerProfile, price: $price);

        return app(OrderService::class)->create($service, $this->orderData());
    }

    private function pay(Order $order, string $ref = 'TRF-001'): void
    {
        app(PaymentService::class)->verify($order, $this->admin, 'Transfer Bank', $ref);
    }

    /* ---------- pembayaran ---------- */

    public function test_verifikasi_membuat_lunas_dan_komisi_tiga_persen_dari_harga_pesanan(): void
    {
        $order = $this->newOrder(450000);

        $payment = app(PaymentService::class)->verify($order, $this->admin, 'QRIS', 'REF-12345', 'Mutasi cocok');

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(450000, $payment->amount);
        $this->assertSame($this->admin->id, $payment->recorded_by);
        $this->assertNotNull($payment->paid_at);

        $c = Commission::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(13500, $c->commission_amount);
        $this->assertSame(436500, $c->provider_net_amount);
        $this->assertSame('0.0300', $c->commission_rate);
        $this->assertSame('recorded', $c->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Verifikasi pembayaran', 'entity_id' => $order->order_code]);
    }

    public function test_komisi_memakai_harga_snapshot_walau_harga_jasa_berubah(): void
    {
        $order = $this->newOrder(100000);
        $order->service->forceFill(['price' => 999999])->save();

        $this->pay($order);

        $this->assertSame(3000, Commission::where('order_id', $order->id)->value('commission_amount'));
    }

    public function test_pembayaran_tidak_bisa_dicatat_dua_kali(): void
    {
        $order = $this->newOrder();
        $this->pay($order);

        try {
            $this->pay($order, 'TRF-002');
            $this->fail('Pembayaran ganda seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('sudah tercatat lunas', $e->getMessage());
        }

        $this->assertSame(1, Commission::where('order_id', $order->id)->count());
        $this->assertSame(1, $order->statusLogs()->where('note', 'Pembayaran terverifikasi')->count());
    }

    public function test_hanya_admin_aktif_yang_boleh_memverifikasi(): void
    {
        $order = $this->newOrder();
        $inactiveAdmin = $this->makeUser(Role::Admin, ['is_active' => false]);

        foreach ([$this->provider, $this->makeUser(Role::Customer), $inactiveAdmin] as $who) {
            try {
                app(PaymentService::class)->verify($order, $who, 'Transfer Bank', 'X-1');
                $this->fail('Seharusnya ditolak untuk '.$who->role->value);
            } catch (AuthorizationException) {
                $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);
            }
        }
        $this->assertSame(0, Commission::count());
    }

    public function test_metode_tidak_dikenal_dan_referensi_ganda_ditolak(): void
    {
        $a = $this->newOrder();
        $b = $this->newOrder();

        try {
            app(PaymentService::class)->verify($a, $this->admin, 'Bitcoin', 'R-1');
            $this->fail('Metode asing seharusnya ditolak.');
        } catch (BusinessRuleException) {
        }

        $this->pay($a, 'DUP-REF');
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Referensi pembayaran sudah dipakai');
        $this->pay($b, 'DUP-REF');
    }

    public function test_pesanan_ditolak_tidak_bisa_dibayar(): void
    {
        $order = $this->newOrder();
        app(OrderStatusService::class)->transition($order, OrderStatus::Ditolak, $this->provider, 'Jadwal penuh pada tanggal itu');

        $this->expectException(BusinessRuleException::class);
        $this->pay($order);
    }

    public function test_customer_konfirmasi_transfer_lalu_admin_menandai_gagal_dan_customer_bisa_ulang(): void
    {
        $order = $this->newOrder();
        $svc = app(PaymentService::class);

        $svc->claim($order);
        $this->assertNotNull($order->payment->fresh()->claimed_at);

        $svc->markFailed($order, $this->admin, 'Mutasi belum masuk di rekening');
        $this->assertSame(PaymentStatus::Failed, $order->payment->fresh()->status);

        $svc->claim($order);
        $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);

        $this->pay($order);
        $this->expectException(BusinessRuleException::class);
        $svc->claim($order);
    }

    /* ---------- alur status ---------- */

    public function test_alur_lengkap_provider_setelah_dibayar(): void
    {
        $order = $this->newOrder();
        $flow = app(OrderStatusService::class);
        $this->pay($order);

        foreach ([OrderStatus::Diterima, OrderStatus::Dikerjakan, OrderStatus::Selesai] as $to) {
            $order = $flow->transition($order, $to, $this->provider);
            $this->assertSame($to, $order->status);
        }

        $this->assertSame(['menunggu', 'pembayaran', 'diterima', 'dikerjakan', 'selesai'], $order->statusLogs->pluck('status')->all());
    }

    public function test_pesanan_belum_dibayar_tidak_bisa_diterima(): void
    {
        $order = $this->newOrder();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('pembayaran diverifikasi');
        app(OrderStatusService::class)->transition($order, OrderStatus::Diterima, $this->provider);
    }

    public function test_loncatan_status_dan_perubahan_status_akhir_ditolak(): void
    {
        $order = $this->newOrder();
        $this->pay($order);
        $flow = app(OrderStatusService::class);

        try {
            $flow->transition($order, OrderStatus::Selesai, $this->provider);
            $this->fail('Menunggu langsung selesai seharusnya ditolak.');
        } catch (BusinessRuleException) {
        }

        foreach ([OrderStatus::Diterima, OrderStatus::Dikerjakan, OrderStatus::Selesai] as $to) {
            $flow->transition($order, $to, $this->provider);
        }
        $this->expectException(BusinessRuleException::class);
        $flow->transition($order, OrderStatus::Dibatalkan, $this->admin, 'Dibatalkan setelah selesai');
    }

    public function test_provider_lain_dan_customer_tidak_boleh_mengubah_status(): void
    {
        $order = $this->newOrder();
        $this->pay($order);
        $flow = app(OrderStatusService::class);

        foreach ([$this->makeProvider(), $this->makeUser(Role::Customer)] as $who) {
            try {
                $flow->transition($order, OrderStatus::Diterima, $who);
                $this->fail('Seharusnya ditolak untuk '.$who->role->value);
            } catch (AuthorizationException) {
                $this->assertSame(OrderStatus::Menunggu, $order->fresh()->status);
            }
        }
    }

    public function test_provider_tidak_boleh_membatalkan_tetapi_admin_boleh(): void
    {
        $order = $this->newOrder();
        $flow = app(OrderStatusService::class);

        try {
            $flow->transition($order, OrderStatus::Dibatalkan, $this->provider, 'Ingin membatalkan');
            $this->fail('Provider tidak boleh membatalkan.');
        } catch (AuthorizationException) {
        }

        $order = $flow->transition($order, OrderStatus::Dibatalkan, $this->admin, 'Customer minta batal');
        $this->assertSame(OrderStatus::Dibatalkan, $order->status);
        $this->assertSame(PaymentStatus::Cancelled, $order->payment->status);
    }

    public function test_penolakan_wajib_beralasan(): void
    {
        $order = $this->newOrder();

        $this->expectException(BusinessRuleException::class);
        app(OrderStatusService::class)->transition($order, OrderStatus::Ditolak, $this->provider, '');
    }

    public function test_menolak_pesanan_yang_sudah_lunas_membatalkan_komisi(): void
    {
        $order = $this->newOrder();
        $this->pay($order);

        app(OrderStatusService::class)->transition($order, OrderStatus::Ditolak, $this->provider, 'Tidak sanggup mengerjakan');

        $this->assertSame('void', Commission::where('order_id', $order->id)->value('status'));
        $this->assertSame(PaymentStatus::Paid, $order->payment->fresh()->status, 'Dana tetap tercatat; pengembalian ditangani Admin.');
    }
}
