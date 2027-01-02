<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReportingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesFixtures;
use Tests\TestCase;

class Batch3FeatureTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    public function test_laporan_admin_tetap_aman_ketika_jasa_atau_provider_di_soft_delete(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $provider = $this->makeProvider();
        $service = $this->makeService($provider->providerProfile, price: 80000);
        $order = app(OrderService::class)->create($service, $this->orderData());

        app(PaymentService::class)->verify($order, $admin, 'Transfer Bank', 'REF-DEL-1');
        $order->forceFill(['status' => OrderStatus::Selesai])->save();

        // Simulasikan jasa dan provider diarsipkan/soft-delete setelah transaksi selesai.
        $service->delete();
        $provider->providerProfile->delete();

        $reports = app(ReportingService::class);
        $byCategory = $reports->byCategory();
        $rows = collect($reports->rows());

        $this->assertCount(1, $byCategory);
        $this->assertSame('Desain', $byCategory->first()['category']);
        $this->assertCount(1, $rows);
        $this->assertSame($order->order_code, $rows->first()[0]);
        $this->assertSame($provider->providerProfile->display_name, $rows->first()[2]);
    }

    public function test_katalog_filter_pencarian_harga_dan_urut_berfungsi(): void
    {
        $provider = $this->makeProvider();
        $murah = $this->makeService($provider->providerProfile, price: 25000, title: 'Poster Murah');
        $mahal = $this->makeService($provider->providerProfile, price: 350000, title: 'Branding Mahal');

        $this->get('/katalog?harga=murah&urut=termurah')
            ->assertOk()
            ->assertSee($murah->title)
            ->assertDontSee($mahal->title);

        $this->get('/katalog?q=Branding')
            ->assertOk()
            ->assertSee($mahal->title)
            ->assertDontSee($murah->title);
    }

    public function test_katalog_menampilkan_empty_state_ketika_filter_tidak_cocok(): void
    {
        $this->get('/katalog?q=tidak-ada-sama-sekali')
            ->assertOk()
            ->assertSee('Tidak ada jasa yang cocok')
            ->assertSee('Reset filter');
    }
}
