<?php

namespace App\Support;

use App\Enums\Role;

/** Tiga pintu masuk terpisah: customer, provider, admin (admin + superadmin). */
final class Portal
{
    /** @return list<Role> */
    public static function roles(string $portal): array
    {
        return match ($portal) {
            'customer' => [Role::Customer],
            'provider' => [Role::Provider],
            'admin' => [Role::Admin, Role::Superadmin],
            default => abort(404),
        };
    }

    /** @return array<string, mixed> */
    public static function meta(string $portal): array
    {
        return match ($portal) {
            'customer' => ['title' => 'Masuk ke akun MINGLE', 'subtitle' => 'Akun bersifat opsional, untuk melihat riwayat pesanan. Memesan jasa tidak perlu akun.', 'post' => 'login.store', 'remember' => true, 'register' => true, 'noindex' => false],
            'provider' => ['title' => 'Masuk Penyedia Jasa', 'subtitle' => 'Akun dibuat Admin setelah data onboarding kamu divalidasi.', 'post' => 'provider.login.store', 'remember' => true, 'register' => false, 'noindex' => true],
            'admin' => ['title' => 'Portal Admin', 'subtitle' => 'Khusus pengelola MINGLE.', 'post' => 'admin.login.store', 'remember' => false, 'register' => false, 'noindex' => true],
            default => abort(404),
        };
    }
}
