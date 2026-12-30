<?php

namespace App\Enums;

enum Role: string
{
    case Customer = 'customer';
    case Provider = 'provider';
    case Admin = 'admin';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Provider => 'Provider',
            self::Admin => 'Admin',
            self::Superadmin => 'Superadmin',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Customer => 'neutral',
            self::Provider => 'info',
            self::Admin => 'brand',
            self::Superadmin => 'brand',
        };
    }

    /** Halaman utama setelah login. Superadmin sementara memakai dashboard admin (batch 6). */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Customer => 'customer.home',
            self::Provider => 'provider.dashboard',
            self::Admin => 'admin.dashboard',
            self::Superadmin => 'system.overview',
        };
    }

    /** Pintu masuk (portal) milik role ini. */
    public function loginRoute(): string
    {
        return match ($this) {
            self::Customer => 'login',
            self::Provider => 'provider.login',
            self::Admin, self::Superadmin => 'admin.login',
        };
    }
}
