<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\ServiceReport;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderTrackingService;
use App\Services\ReviewService;
use App\Services\ServiceReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class ReviewReportTrackingTest extends TestCase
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

    private function order(OrderStatus $status = OrderStatus::Menunggu): Order
    {
        $order = app(OrderService::class)->create($this->makeService($this->provider->providerProfile), $this->orderData());
        $order->forceFill(['status' => $status])->save();

        return $order;
    }

    /* ---------- review (FR-08, BR-09) ---------- */

    public function test_review_hanya_setelah_selesai_dan_satu_per_pesanan(): void
    {
        $reviews = app(ReviewService::class);

        foreach ([OrderStatus::Menunggu, OrderStatus::Dikerjakan, OrderStatus::Ditolak] as $status) {
            try {
                $reviews->create($this->order($status), 5, 'Bagus');
                $this->fail("Review tidak boleh untuk status {$status->value}.");
            } catch (BusinessRuleException) {
            }
        }

        $done = $this->order(OrderStatus::Selesai);
        $review = $reviews->create($done, 5, 'Rapi dan cepat!');
        $this->assertSame(5, $review->rating);
        $this->assertSame($done->service_id, $review->service_id);

        $this->expectException(BusinessRuleException::class);
        $reviews->create($done, 4, 'Ulasan kedua');
    }

    public function test_rating_harus_satu_sampai_lima(): void
    {
        $done = $this->order(OrderStatus::Selesai);

        foreach ([0, 6, -1] as $bad) {
            try {
                app(ReviewService::class)->create($done, $bad);
                $this->fail("Rating {$bad} seharusnya ditolak.");
            } catch (BusinessRuleException) {
            }
        }
        $this->assertSame(0, $done->review()->count());
    }

    /* ---------- laporan layanan (FR-37) ---------- */

    private function report(?string $ip = '10.0.0.1', ?ServiceStatus $status = null)
    {
        $service = $this->makeService($this->provider->providerProfile);

        return [$service, fn (string $ipx = '10.0.0.1') => app(ServiceReportService::class)->report($service, 'Anonim', 'Dugaan penipuan', 'Deskripsi jasa tidak sesuai kenyataan.', $ipx)];
    }

    public function test_laporan_tersimpan_tanpa_ip_mentah_dan_tersembunyi_dari_serialisasi(): void
    {
        [$service, $send] = $this->report();

        $report = $send('203.0.113.7');

        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertStringNotContainsString('203.0.113.7', json_encode($report->getAttributes()));
        $this->assertArrayNotHasKey('reporter_hash', $report->toArray());
        $this->assertSame(64, strlen($report->reporter_hash));
    }

    public function test_laporan_ganda_dan_spam_dibatasi(): void
    {
        [$service, $send] = $this->report();
        $send('198.51.100.1');

        try {
            $send('198.51.100.1');
            $this->fail('Laporan ganda seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('sudah menunggu ditinjau', $e->getMessage());
        }

        // IP yang sama membuat banyak laporan ke jasa berbeda: dibatasi per jam.
        $svc = app(ServiceReportService::class);
        $svc->report($this->makeService($this->provider->providerProfile, title: 'Jasa Dua Berbeda'), null, 'Dugaan penipuan', 'Laporan kedua dari IP sama.', '198.51.100.1');
        $svc->report($this->makeService($this->provider->providerProfile, title: 'Jasa Tiga Berbeda'), null, 'Dugaan penipuan', 'Laporan ketiga dari IP sama.', '198.51.100.1');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Terlalu banyak laporan');
        $svc->report($this->makeService($this->provider->providerProfile, title: 'Jasa Empat Berbeda'), null, 'Dugaan penipuan', 'Laporan keempat dari IP sama.', '198.51.100.1');
    }

    public function test_alasan_tidak_valid_dan_jasa_tidak_terbit_ditolak(): void
    {
        $svc = app(ServiceReportService::class);
        $service = $this->makeService($this->provider->providerProfile);
        $hidden = $this->makeService($this->provider->providerProfile, ServiceStatus::Pending, title: 'Jasa Belum Terbit');

        foreach ([
            fn () => $svc->report($service, null, 'Alasan ngawur', 'Deskripsi cukup panjang.', '10.1.1.1'),
            fn () => $svc->report($service, null, 'Dugaan penipuan', 'pendek', '10.1.1.1'),
            fn () => $svc->report($hidden, null, 'Dugaan penipuan', 'Deskripsi cukup panjang.', '10.1.1.1'),
        ] as $call) {
            try {
                $call();
                $this->fail('Seharusnya ditolak.');
            } catch (BusinessRuleException) {
            }
        }
        $this->assertSame(0, ServiceReport::count());
    }

    public function test_admin_menangani_laporan_dan_menonaktifkan_jasa(): void
    {
        [$service, $send] = $this->report();
        $report = $send();
        $svc = app(ServiceReportService::class);

        $svc->handle($report, $this->admin, ReportStatus::Reviewing, 'Meminta klarifikasi provider');
        $this->assertSame(ReportStatus::Reviewing, $report->fresh()->status);

        $svc->handle($report->fresh(), $this->admin, ReportStatus::Resolved, 'Terbukti menyesatkan, jasa dinonaktifkan.', deactivateService: true);

        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
        $this->assertSame($this->admin->id, $report->fresh()->handled_by);
        $this->assertSame(ServiceStatus::Inactive, $service->fresh()->status);
        $this->assertFalse($service->fresh()->isOrderable());

        $this->expectException(BusinessRuleException::class);
        $svc->handle($report->fresh(), $this->admin, ReportStatus::Rejected, 'Sudah selesai ditangani.');
    }

    public function test_hanya_admin_yang_boleh_menangani_laporan(): void
    {
        [, $send] = $this->report();
        $report = $send();

        $this->expectException(AuthorizationException::class);
        app(ServiceReportService::class)->handle($report, $this->provider, ReportStatus::Rejected, 'Provider mencoba menutup laporan.');
    }

    /* ---------- tracking (FR-07, NFR-10) ---------- */

    public function test_kode_benar_ditemukan_dan_tampilan_publik_tidak_memuat_kontak(): void
    {
        $order = $this->order();
        $tracking = app(OrderTrackingService::class);

        $found = $tracking->lookup('  '.strtolower($order->order_code).' ', '10.2.2.2');
        $this->assertTrue($found->is($order));

        $view = $tracking->publicView($found);
        $json = json_encode($view);
        $this->assertSame($order->order_code, $view['code']);
        $this->assertStringNotContainsString('alya.putri@mingle.test', $json);
        $this->assertStringNotContainsString('0812-5550-2231', $json);
        $this->assertStringNotContainsString('Poster seminar kampus', $json, 'Detail pekerjaan tidak ditampilkan.');
    }

    public function test_kode_salah_atau_berformat_aneh_ditolak_dan_dibatasi(): void
    {
        $order = $this->order();
        $tracking = app(OrderTrackingService::class);

        foreach (['MNG-AAAAAA', 'BUKAN-KODE', "MNG-ABCDEF' OR 1=1--", '', 'MNG-0O1ILL'] as $bad) {
            try {
                $tracking->lookup($bad, '10.3.3.3');
                $this->fail("Kode {$bad} seharusnya ditolak.");
            } catch (BusinessRuleException $e) {
                $this->assertNull($e->retryAfter);
            }
        }

        // Percobaan kelima gagal mengunci; kode yang BENAR pun ditolak selama terkunci.
        try {
            $tracking->lookup($order->order_code, '10.3.3.3');
            $this->fail('Seharusnya terkunci.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Terlalu banyak percobaan', $e->getMessage());
            $this->assertGreaterThan(0, $e->retryAfter);
        }

        // IP lain tidak ikut terkunci.
        $this->assertTrue($tracking->lookup($order->order_code, '10.4.4.4')->is($order));
    }

    public function test_pencarian_berhasil_mereset_hitungan_gagal(): void
    {
        $order = $this->order();
        $tracking = app(OrderTrackingService::class);

        for ($round = 0; $round < 3; $round++) {
            for ($i = 0; $i < 3; $i++) {
                try {
                    $tracking->lookup('MNG-AAAAAA', '10.5.5.5');
                } catch (BusinessRuleException) {
                }
            }
            $this->assertTrue($tracking->lookup($order->order_code, '10.5.5.5')->is($order));
        }
    }
}
