<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Commission;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Pembayaran MVP = transfer manual + verifikasi Admin (SRS 13.1).
 * Nominal SELALU dari harga snapshot pada pesanan, tidak pernah dari input.
 */
class PaymentService
{
    /** Customer menyatakan sudah transfer (belum berarti lunas). Boleh diulang tanpa efek samping. */
    public function claim(Order $order): Payment
    {
        return DB::transaction(function () use ($order) {
            $o = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $p = $o->payment()->lockForUpdate()->firstOrFail();

            if ($o->status->isFinal()) {
                throw new BusinessRuleException('Pesanan ini sudah selesai, ditolak, atau dibatalkan.');
            }
            if ($p->status === PaymentStatus::Paid) {
                throw new BusinessRuleException('Pembayaran pesanan ini sudah tercatat lunas.');
            }

            $p->forceFill(['status' => PaymentStatus::Pending, 'claimed_at' => now()])->save();
            $o->recordStatus('pembayaran', null, 'Customer', 'Customer mengonfirmasi sudah transfer');

            return $p;
        });
    }

    public function verify(Order $order, User $admin, string $method, ?string $reference = null, ?string $note = null): Payment
    {
        $this->ensureStaff($admin);

        if (! in_array($method, config('mingle.payment_methods'), true)) {
            throw new BusinessRuleException('Metode pembayaran tidak dikenal.');
        }
        $reference = ($reference = trim((string) $reference)) === '' ? null : mb_substr($reference, 0, 60);

        try {
            return DB::transaction(function () use ($order, $admin, $method, $reference, $note) {
                $o = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
                $p = $o->payment()->lockForUpdate()->firstOrFail();

                if ($p->status === PaymentStatus::Paid) {
                    throw new BusinessRuleException('Pembayaran pesanan ini sudah tercatat lunas.');
                }
                if (in_array($o->status, [OrderStatus::Ditolak, OrderStatus::Dibatalkan], true)) {
                    throw new BusinessRuleException('Pesanan sudah ditolak atau dibatalkan, pembayaran tidak bisa dicatat.');
                }
                if ($reference !== null && Payment::query()->where('reference', $reference)->whereKeyNot($p->id)->exists()) {
                    throw new BusinessRuleException('Referensi pembayaran sudah dipakai pesanan lain.');
                }

                $p->forceFill([
                    'amount' => $o->price,
                    'status' => PaymentStatus::Paid,
                    'method' => $method,
                    'reference' => $reference,
                    'paid_at' => now(),
                    'recorded_by' => $admin->id,
                    'note' => $note ? mb_substr(trim($note), 0, 255) : null,
                ])->save();

                $calc = CommissionCalculator::for($o->price);
                (new Commission)->forceFill([
                    'order_id' => $o->id,
                    'commission_rate' => $calc['rate'],
                    'commission_amount' => $calc['commission'],
                    'provider_net_amount' => $calc['net'],
                    'status' => 'recorded',
                    'recorded_at' => now(),
                ])->save();

                $o->recordStatus('pembayaran', $admin, $admin->name, 'Pembayaran terverifikasi');
                AuditLog::record('Verifikasi pembayaran', 'payment', $o->order_code, "Lunas {$method}, komisi {$calc['commission']}, provider {$calc['net']}", null, $admin->id);

                return $p;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Referensi pembayaran sudah dipakai pesanan lain.');
        }
    }

    /** Admin menandai transfer tidak ditemukan. Customer boleh mengonfirmasi ulang lewat claim(). */
    public function markFailed(Order $order, User $admin, string $note): Payment
    {
        $this->ensureStaff($admin);
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw new BusinessRuleException('Catatan wajib diisi (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($order, $admin, $note) {
            $o = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $p = $o->payment()->lockForUpdate()->firstOrFail();

            if ($o->status->isFinal()) {
                throw new BusinessRuleException('Pesanan ini sudah selesai, ditolak, atau dibatalkan.');
            }
            if ($p->status === PaymentStatus::Paid) {
                throw new BusinessRuleException('Pembayaran yang sudah lunas tidak bisa ditandai gagal.');
            }

            $p->forceFill(['status' => PaymentStatus::Failed, 'note' => mb_substr($note, 0, 255), 'recorded_by' => $admin->id])->save();
            $o->recordStatus('pembayaran', $admin, $admin->name, 'Pembayaran belum ditemukan: '.$note);
            AuditLog::record('Pembayaran gagal', 'payment', $o->order_code, $note, null, $admin->id);

            return $p;
        });
    }

    private function ensureStaff(User $user): void
    {
        if (! $user->is_active || $user->role !== Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh mengelola pembayaran.');
        }
    }
}
