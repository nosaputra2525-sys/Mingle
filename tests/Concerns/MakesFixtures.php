<?php

namespace Tests\Concerns;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderCodeGenerator;
use Illuminate\Support\Str;

trait MakesFixtures
{
    protected string $password = 'password-12345';

    /** Pesan error validasi pertama dari sesi (struktur flash: errors.default.messages.<key>.0). */
    protected function firstError(string $key = 'email'): ?string
    {
        $errors = session('errors');

        return $errors instanceof \Illuminate\Support\ViewErrorBag
            ? $errors->first($key)
            : ($errors['default']['messages'][$key][0] ?? null);
    }

    protected function makeUser(Role $role, array $attrs = []): User
    {
        $user = new User([
            'name' => $attrs['name'] ?? ucfirst($role->value).' Uji',
            'email' => $attrs['email'] ?? $role->value.Str::lower(Str::random(6)).'@mingle.test',
            'password' => $this->password,
        ]);
        $verified = $attrs['verified'] ?? true;
        $user->forceFill([
            'role' => $role,
            'is_active' => $attrs['is_active'] ?? true,
            'email_verified_at' => $verified ? now() : null,
        ])->save();

        return $user;
    }

    protected function makeProvider(array $attrs = [], VerificationStatus $status = VerificationStatus::Approved): User
    {
        $user = $this->makeUser(Role::Provider, $attrs);
        $profile = new ProviderProfile(['display_name' => $user->name]);
        $profile->forceFill(['user_id' => $user->id, 'verification_status' => $status])->save();

        return $user;
    }

    protected function makeService(ProviderProfile $provider, ServiceStatus $status = ServiceStatus::Published, int $price = 25000, string $title = 'Desain Poster Kreatif'): Service
    {
        $cat = Category::firstOrCreate(['slug' => 'desain'], ['name' => 'Desain', 'is_active' => true]);
        $service = new Service(['category_id' => $cat->id, 'title' => $title, 'description' => 'Poster acara, seminar, dan promosi usaha dengan dua kali revisi.', 'price' => $price, 'estimated_days' => 2]);
        $service->forceFill(['provider_id' => $provider->id, 'status' => $status])->save();

        return $service;
    }

    protected function orderData(array $over = []): array
    {
        return array_merge([
            'customer_name' => 'Alya Putri',
            'customer_contact' => '0812-5550-2231',
            'customer_email' => 'Alya.Putri@Mingle.Test',
            'job_details' => 'Poster seminar kampus ukuran A3 tema ungu.',
            'deadline' => now()->addDays(5)->toDateString(),
        ], $over);
    }

    protected function makeOrder(ProviderProfile $provider, string $customerEmail): Order
    {
        $cat = Category::firstOrCreate(['slug' => 'desain'], ['name' => 'Desain', 'is_active' => true]);
        $service = new Service(['category_id' => $cat->id, 'title' => 'Jasa Uji', 'description' => 'Deskripsi', 'price' => 25000]);
        $service->forceFill(['provider_id' => $provider->id, 'status' => ServiceStatus::Published])->save();

        $order = new Order([
            'customer_name' => 'Tamu',
            'customer_contact' => '081234567890',
            'customer_email' => $customerEmail,
            'job_details' => 'Detail pekerjaan uji',
            'deadline' => now()->addDays(3),
        ]);
        $order->forceFill([
            'order_code' => OrderCodeGenerator::make(),
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'service_title' => $service->title,
            'price' => 25000,
            'status' => OrderStatus::Menunggu,
        ])->save();

        return $order;
    }
}
