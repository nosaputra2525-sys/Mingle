<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use Illuminate\Support\Facades\RateLimiter;

/** Pelacakan pesanan lewat kode, dengan pembatasan percobaan (FR-07, NFR-09, NFR-10). */
class OrderTrackingService
{
    public function lookup(string $code, string $ip): Order
    {
        $key = 'track:'.hash_hmac('sha256', $ip, (string) config('app.key'));
        $max = (int) config('mingle.tracking.max_failures');
        $lock = (int) config('mingle.tracking.lock_seconds');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $wait = RateLimiter::availableIn($key);
            throw (new BusinessRuleException("Terlalu banyak percobaan. Coba lagi dalam {$wait} detik."))->retryAfter($wait);
        }

        $code = strtoupper(trim($code));
        $order = OrderCodeGenerator::isValid($code)
            ? Order::query()->with(['service', 'provider', 'payment', 'statusLogs'])->where('order_code', $code)->first()
            : null;

        if (! $order) {
            RateLimiter::hit($key, $lock);
            throw new BusinessRuleException('Kode pesanan tidak ditemukan.');
        }

        RateLimiter::clear($key);

        return $order;
    }

    /** 0 dibuat, 1 pembayaran lunas/diterima, 2 dikerjakan, 3 selesai, -1 ditolak/dibatalkan. */
    public function stage(Order $order): int
    {
        return match ($order->status) {
            \App\Enums\OrderStatus::Ditolak, \App\Enums\OrderStatus::Dibatalkan => -1,
            \App\Enums\OrderStatus::Selesai => 3,
            \App\Enums\OrderStatus::Dikerjakan => 2,
            \App\Enums\OrderStatus::Diterima => 1,
            default => $order->payment->status === \App\Enums\PaymentStatus::Paid ? 1 : 0,
        };
    }

    /** Data yang boleh tampil di halaman pelacakan: tanpa kontak dan email customer (FR-07, BR-13). */
    public function publicView(Order $order): array
    {
        return [
            'code' => $order->order_code,
            'service' => $order->service_title,
            'provider' => $order->provider->display_name,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment' => $order->payment->status->value,
            'payment_label' => $order->payment->status->label(),
            'price' => $order->price,
            'ordered_at' => $order->created_at,
            'timeline' => $order->statusLogs->map(fn ($l) => ['status' => $l->status, 'note' => $l->note, 'at' => $l->created_at])->all(),
        ];
    }
}
