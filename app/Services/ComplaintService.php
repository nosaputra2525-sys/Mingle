<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Komplain transaksi (FR-25, SRS 6.11). Dibuat customer lewat kode pesanan, ditangani Admin. */
class ComplaintService
{
    public function create(Order $order, string $description): Complaint
    {
        $description = trim($description);
        if (mb_strlen($description) < 10) {
            throw new BusinessRuleException('Jelaskan komplainmu minimal 10 karakter.');
        }
        return DB::transaction(function () use ($order, $description) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->complaints()->whereIn('status', [ComplaintStatus::Baru->value, ComplaintStatus::Diproses->value])->exists()) {
                throw new BusinessRuleException('Komplain untuk pesanan ini masih ditangani Admin.');
            }

            $complaint = new Complaint(['description' => mb_substr($description, 0, 1000)]);
            $complaint->forceFill(['order_id' => $locked->id, 'status' => ComplaintStatus::Baru])->save();
            AuditLog::record('Buat komplain', 'complaint', $complaint->id, "Pesanan {$locked->order_code}", 'Customer', $locked->user_id);

            return $complaint;
        });
    }

    public function handle(Complaint $complaint, User $admin, ComplaintStatus $to, string $note): Complaint
    {
        if (! $admin->is_active || $admin->role !== Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh menangani komplain.');
        }
        $allowed = match ($complaint->status) {
            ComplaintStatus::Baru => [ComplaintStatus::Diproses, ComplaintStatus::Selesai],
            ComplaintStatus::Diproses => [ComplaintStatus::Selesai],
            default => [],
        };
        if (! in_array($to, $allowed, true)) {
            throw new BusinessRuleException('Status komplain tidak bisa diubah ke '.$to->label().'.');
        }
        $note = trim($note);
        if (mb_strlen($note) < 10) {
            throw new BusinessRuleException('Catatan penanganan wajib diisi (minimal 10 karakter).');
        }

        return DB::transaction(function () use ($complaint, $admin, $to, $note) {
            $complaint->forceFill(['status' => $to, 'handled_by' => $admin->id, 'resolution_note' => mb_substr($note, 0, 1000)])->save();
            AuditLog::record('Tangani komplain', 'complaint', $complaint->id, $to->label().': '.mb_substr($note, 0, 120), null, $admin->id);

            return $complaint;
        });
    }
}
