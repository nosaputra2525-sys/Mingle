<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Services\ComplaintService;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\ServiceModerationService;
use App\Services\ServiceReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class Batch2WorkflowTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    public function test_superadmin_ditolak_pada_service_operasi_bisnis_admin(): void
    {
        $superadmin = $this->makeUser(Role::Superadmin);
        $provider = $this->makeProvider();
        $published = $this->makeService($provider->providerProfile);
        $pending = $this->makeService($provider->providerProfile, ServiceStatus::Pending, title: 'Jasa Pending Uji');
        $order = app(OrderService::class)->create($published, $this->orderData());
        $report = app(ServiceReportService::class)->report($published, 'Pelapor', 'Dugaan penipuan', 'Deskripsi laporan cukup panjang.', '10.9.9.9');

        foreach ([
            fn () => app(OrderStatusService::class)->transition($order, OrderStatus::Dibatalkan, $superadmin, 'Alasan cukup panjang'),
            fn () => app(PaymentService::class)->verify($order, $superadmin, 'Transfer Bank', 'REF-SA-1'),
            fn () => app(ServiceModerationService::class)->approve($pending, $superadmin),
            fn () => app(ServiceReportService::class)->handle($report, $superadmin, \App\Enums\ReportStatus::Resolved, 'Catatan cukup panjang'),
        ] as $call) {
            try {
                $call();
                $this->fail('Superadmin tidak boleh mengeksekusi service bisnis Admin.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertTrue(true);
    }

    public function test_pembayaran_gagal_ditolak_jika_pesanan_sudah_final(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $provider = $this->makeProvider();
        $service = $this->makeService($provider->providerProfile);
        $order = app(OrderService::class)->create($service, $this->orderData());

        app(OrderStatusService::class)->transition($order, OrderStatus::Dibatalkan, $admin, 'Dibatalkan oleh Admin');

        $this->expectException(BusinessRuleException::class);
        app(PaymentService::class)->markFailed($order->fresh(), $admin, 'Transfer tidak ditemukan');
    }

    public function test_komplain_baru_dapat_dibuat_lagi_setelah_komplain_sebelumnya_selesai(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $provider = $this->makeProvider();
        $service = $this->makeService($provider->providerProfile);
        $order = app(OrderService::class)->create($service, $this->orderData());
        $complaints = app(ComplaintService::class);

        $first = $complaints->create($order, 'Pekerjaan belum sesuai kesepakatan awal.');

        try {
            $complaints->create($order, 'Komplain kedua saat pertama masih terbuka.');
            $this->fail('Komplain terbuka ganda seharusnya ditolak.');
        } catch (BusinessRuleException) {
        }

        $complaints->handle($first, $admin, ComplaintStatus::Selesai, 'Masalah sudah diselesaikan bersama.');
        $second = $complaints->create($order, 'Ada kendala lanjutan setelah revisi.');
        $this->assertSame(ComplaintStatus::Baru, $second->status);
    }

    public function test_komisi_historis_tidak_berubah_saat_konfigurasi_berubah_dan_void_saat_batal(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $provider = $this->makeProvider();
        $service = $this->makeService($provider->providerProfile, price: 100000);
        $order = app(OrderService::class)->create($service, $this->orderData());

        app(PaymentService::class)->verify($order, $admin, 'Transfer Bank', 'REF-HIST-1');
        config(['mingle.commission_bps' => 1000]); // Ubah ke 10% setelah transaksi lunas.

        $commission = $order->commission()->firstOrFail();
        $this->assertSame('0.0300', $commission->commission_rate);
        $this->assertSame(3000, $commission->commission_amount);
        $this->assertSame(97000, $commission->provider_net_amount);
        $this->assertSame('recorded', $commission->status);

        app(OrderStatusService::class)->transition($order->fresh(), OrderStatus::Dibatalkan, $admin, 'Pembatalan setelah lunas');
        $this->assertSame('void', $commission->fresh()->status);
    }
}
