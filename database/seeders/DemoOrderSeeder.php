<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\ComplaintService;
use App\Services\ProviderAdminService;
use App\Services\ServiceReportService;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use Illuminate\Database\Seeder;

/** Pesanan contoh lewat service yang sama dengan aplikasi asli, jadi data demo ikut menguji alurnya. */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::query()->exists()) {
            return;
        }

        $admin = User::where('email', 'rani@mingle.test')->firstOrFail();
        $alya = User::where('email', 'alya@mingle.test')->firstOrFail();
        $services = Service::published()->get()->keyBy('title');
        $orders = app(OrderService::class);
        $flow = app(OrderStatusService::class);
        $pay = app(PaymentService::class);

        // [jasa, nama, email, sampai status, pelanggan login?, rating]
        $plan = [
            ['Desain Poster Kreatif', 'Alya Putri', 'alya@mingle.test', 'selesai', true, 5, 'Poster seminar jadi lebih hidup. Revisi tanggal dikerjakan di hari yang sama.'],
            ['Les Privat Matematika', 'Alya Putri', 'alya@mingle.test', 'selesai', true, 5, 'Penjelasan kalkulusnya runtut, jadi paham konsep.'],
            ['Desain Logo & Identitas Brand', 'Salsa Amelia', 'salsa@mingle.test', 'selesai', false, 5, 'Logonya pas banget dengan karakter brand saya. Komunikasi lancar dan hasilnya rapi!'],
            ['Desain Konten Instagram', 'Fajar Ramadhan', 'fajar@mingle.test', 'selesai', false, 4, 'Desainnya konsisten dan menarik. Revisi cepat.'],
            ['Desain Poster Kreatif', 'Naufal Hakim', 'naufal@mingle.test', 'selesai', false, 4, 'Hasil bagus, hanya perlu satu putaran revisi untuk ukuran font.'],
            ['Les Privat Matematika', 'Alya Putri', 'alya@mingle.test', 'dikerjakan', true, null, null],
            ['Desain Logo & Identitas Brand', 'Dewi Lestari', 'dewi@mingle.test', 'dikerjakan', false, null, null],
            ['Desain Poster Kreatif', 'Alya Putri', 'alya@mingle.test', 'menunggu', true, null, null],
        ];

        foreach ($plan as [$title, $name, $email, $until, $login, $rating, $comment]) {
            $service = $services[$title];
            $order = $orders->create($service, [
                'customer_name' => $name, 'customer_contact' => '0812-5550-'.random_int(1000, 9999), 'customer_email' => $email,
                'job_details' => "Pesanan contoh untuk {$title}, mohon konfirmasi sebelum mulai mengerjakan.",
                'deadline' => now()->addDays(7)->toDateString(),
            ], $login ? $alya : null);

            if ($until === 'menunggu') {
                $pay->claim($order); // transfer sudah dikonfirmasi customer, menunggu verifikasi Admin
                continue;
            }

            $provider = $service->provider->user;
            $pay->verify($order, $admin, 'Transfer Bank', 'DEMO-'.$order->order_code);
            foreach ([OrderStatus::Diterima, OrderStatus::Dikerjakan, OrderStatus::Selesai] as $to) {
                $flow->transition($order, $to, $provider);
                if ($to->value === $until) {
                    break;
                }
            }
            if ($rating) {
                app(ReviewService::class)->create($order->refresh(), $rating, $comment);
            }
        }

        // Data demo untuk halaman Admin: komplain, laporan layanan, dan calon provider yang menunggu validasi.
        $working = Order::where('status', OrderStatus::Dikerjakan->value)->first();
        app(ComplaintService::class)->create($working, 'Hasil belum sesuai brief dan permintaan revisi belum dibalas selama dua hari.');
        app(ServiceReportService::class)->report($services['Desain Konten Instagram'], 'Kinanti', 'Informasi jasa menyesatkan', 'Jumlah template yang dijanjikan tidak sesuai dengan yang diterima.', '10.20.30.40');
        app(ProviderAdminService::class)->register($admin, ['name' => 'Fajar Nugraha', 'email' => 'fajar.n@mingle.test', 'provider_type' => 'student', 'university' => 'Universitas Katolik Parahyangan', 'nim' => '6182001', 'skills' => 'Desain grafis, Poster']);
    }
}
