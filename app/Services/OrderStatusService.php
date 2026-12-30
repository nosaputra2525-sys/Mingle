<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /** Alur status yang sah (BR-08). Status akhir (selesai, ditolak, dibatalkan) tidak bisa diubah lagi. */
    private const FLOW = [
        'menunggu' => ['diterima', 'ditolak', 'dibatalkan'],
        'diterima' => ['dikerjakan', 'dibatalkan'],
        'dikerjakan' => ['selesai', 'dibatalkan'],
    ];

    private const PROVIDER_MAY = ['diterima', 'ditolak', 'dikerjakan', 'selesai'];

    public function transition(Order $order, OrderStatus $to, User $actor, ?string $note = null): Order
    {
        $note = $note !== null ? trim($note) : null;

        return DB::transaction(function () use ($order, $to, $actor, $note) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $this->authorize($locked, $to, $actor);

            if (! in_array($to->value, self::FLOW[$locked->status->value] ?? [], true)) {
                throw new BusinessRuleException("Status tidak bisa diubah dari {$locked->status->label()} ke {$to->label()}.");
            }

            $payment = $locked->payment()->lockForUpdate()->firstOrFail();

            if ($to === OrderStatus::Diterima && $payment->status !== PaymentStatus::Paid) {
                throw new BusinessRuleException('Pesanan baru bisa diterima setelah pembayaran diverifikasi Admin.');
            }
            if (in_array($to, [OrderStatus::Ditolak, OrderStatus::Dibatalkan], true) && mb_strlen((string) $note) < 5) {
                throw new BusinessRuleException('Alasan wajib diisi (minimal 5 karakter).');
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to])->save();

            $extra = null;
            if (in_array($to, [OrderStatus::Ditolak, OrderStatus::Dibatalkan], true)) {
                if ($payment->status === PaymentStatus::Paid) {
                    // Refund di luar MVP (SRS 1.4.2): komisi dibatalkan dan Admin menangani pengembalian dana manual.
                    $locked->commission()->update(['status' => 'void']);
                    $extra = ' (pembayaran lunas, perlu penanganan pengembalian dana oleh Admin)';
                } else {
                    $payment->forceFill(['status' => PaymentStatus::Cancelled])->save();
                }
            }

            $locked->recordStatus($to->value, $actor, $actor->name, $note ?: null);
            AuditLog::record('Ubah status pesanan', 'order', $locked->order_code, "{$from->label()} → {$to->label()}".($extra ?? ''), null, $actor->id);

            return $locked->refresh();
        });
    }

    private function authorize(Order $order, OrderStatus $to, User $actor): void
    {
        $ok = match ($actor->role) {
            Role::Admin, Role::Superadmin => true,
            Role::Provider => $order->provider_id === $actor->providerProfile?->id && in_array($to->value, self::PROVIDER_MAY, true),
            default => false,
        };

        if (! $ok || ! $actor->is_active) {
            throw new AuthorizationException('Kamu tidak berhak mengubah status pesanan ini.');
        }
    }
}
