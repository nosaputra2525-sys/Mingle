<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Pengajuan dan moderasi jasa (FR-14, FR-21, FR-36, FR-38; BR-05, BR-17). */
class ServiceModerationService
{
    public static function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'unit' => ['nullable', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'estimated_days' => ['required', 'integer', 'min:1', 'max:90'],
        ];
    }

    /* ---------------- Provider ---------------- */

    /** Jasa baru SELALU berstatus pending dan tidak tampil di katalog sampai disetujui Admin. */
    public function submit(User $provider, array $data): Service
    {
        $profile = $this->approvedProfile($provider);
        $input = $this->validated($data);

        $service = new Service(Arr::only($input, ['category_id', 'title', 'description', 'unit', 'price', 'estimated_days']));
        $service->unit = $input['unit'] ?? 'paket';
        $service->forceFill(['provider_id' => $profile->id, 'status' => ServiceStatus::Pending])->save();

        AuditLog::record('Ajukan layanan', 'service', $service->id, "Mengajukan \"{$service->title}\"", null, $provider->id);

        return $service;
    }

    /**
     * Ubah jasa. Perubahan judul, deskripsi, atau kategori pada jasa yang sudah terbit membuatnya
     * kembali pending (cegah ganti isi setelah disetujui). Perubahan harga/estimasi tidak perlu moderasi
     * karena pesanan lama memakai harga snapshot (BR-06).
     */
    public function update(Service $service, User $provider, array $data): Service
    {
        $this->ensureOwner($service, $provider);
        if (! in_array($service->status, [ServiceStatus::Pending, ServiceStatus::Revision, ServiceStatus::Published, ServiceStatus::Inactive], true)) {
            throw new BusinessRuleException('Jasa dengan status ini tidak bisa diubah.');
        }

        $input = $this->validated($data);
        $sensitive = $service->title !== $input['title']
            || $service->description !== $input['description']
            || (int) $service->category_id !== (int) $input['category_id'];

        $service->fill(Arr::only($input, ['category_id', 'title', 'description', 'unit', 'price', 'estimated_days']));
        $service->unit = $input['unit'] ?? $service->unit;

        $backToReview = $sensitive && $service->status === ServiceStatus::Published;
        if ($backToReview) {
            $service->forceFill(['status' => ServiceStatus::Pending, 'moderated_at' => null]);
        }
        $service->save();

        AuditLog::record('Ubah layanan', 'service', $service->id, $service->title.($backToReview ? ' (kembali menunggu moderasi)' : ''), null, $provider->id);

        return $service;
    }

    /** Setelah diminta perbaikan: provider mengajukan ulang. */
    public function resubmit(Service $service, User $provider): Service
    {
        $this->ensureOwner($service, $provider);
        if ($service->status !== ServiceStatus::Revision) {
            throw new BusinessRuleException('Hanya jasa berstatus "Perlu perbaikan" yang bisa diajukan ulang.');
        }

        $service->forceFill(['status' => ServiceStatus::Pending])->save();
        AuditLog::record('Ajukan ulang layanan', 'service', $service->id, $service->title, null, $provider->id);

        return $service;
    }

    /** Aktif/nonaktif oleh provider. Jasa yang dinonaktifkan Admin tidak bisa diaktifkan sendiri. */
    public function toggleByProvider(Service $service, User $provider): Service
    {
        $this->ensureOwner($service, $provider);

        if ($service->deactivated_by_admin) {
            throw new BusinessRuleException('Jasa ini dinonaktifkan Admin dan tidak bisa diaktifkan sendiri.');
        }
        $to = match ($service->status) {
            ServiceStatus::Published => ServiceStatus::Inactive,
            ServiceStatus::Inactive => ServiceStatus::Published,
            default => throw new BusinessRuleException('Hanya jasa terbit atau nonaktif yang bisa diaktifkan/dinonaktifkan.'),
        };

        $service->forceFill(['status' => $to])->save();
        AuditLog::record('Ubah status layanan', 'service', $service->id, "{$service->title} → {$to->label()}", null, $provider->id);

        return $service;
    }

    public function archive(Service $service, User $provider): Service
    {
        $this->ensureOwner($service, $provider);

        $open = $service->orders()->whereIn('status', [OrderStatus::Menunggu->value, OrderStatus::Diterima->value, OrderStatus::Dikerjakan->value])->exists();
        if ($open) {
            throw new BusinessRuleException('Masih ada pesanan berjalan untuk jasa ini. Selesaikan dulu sebelum diarsipkan.');
        }

        $service->forceFill(['status' => ServiceStatus::Archived])->save();
        AuditLog::record('Arsipkan layanan', 'service', $service->id, $service->title, null, $provider->id);

        return $service;
    }

    /* ---------------- Admin ---------------- */

    /**
     * Setujui jasa. Bila terdeteksi kata kunci kebijakan, Admin harus mengonfirmasi secara sadar
     * ($acknowledgeFlags = true); keputusan akhir ada pada Admin (SRS 2.5.3).
     */
    public function approve(Service $service, User $admin, bool $acknowledgeFlags = false): Service
    {
        $this->ensureStaff($admin);
        $this->ensureStatus($service, [ServiceStatus::Pending]);

        $flags = PolicyScreen::flags($service->title, $service->description);
        if ($flags !== [] && ! $acknowledgeFlags) {
            throw new BusinessRuleException('Terdeteksi indikasi pelanggaran kebijakan: '.implode(', ', $flags).'. Konfirmasi dulu bila tetap ingin menyetujui.');
        }

        return $this->moderate($service, $admin, ServiceStatus::Published, null, 'Setujui layanan');
    }

    public function requestRevision(Service $service, User $admin, string $reason): Service
    {
        $this->ensureStaff($admin);
        $this->ensureStatus($service, [ServiceStatus::Pending]);

        return $this->moderate($service, $admin, ServiceStatus::Revision, $this->reason($reason), 'Minta perbaikan layanan');
    }

    public function reject(Service $service, User $admin, string $reason): Service
    {
        $this->ensureStaff($admin);
        $this->ensureStatus($service, [ServiceStatus::Pending, ServiceStatus::Revision]);

        return $this->moderate($service, $admin, ServiceStatus::Rejected, $this->reason($reason), 'Tolak layanan');
    }

    /** Nonaktifkan jasa yang sudah terbit. Alasan dan waktu tercatat (FR-38). */
    public function deactivate(Service $service, User $admin, string $reason): Service
    {
        $this->ensureStaff($admin);
        $this->ensureStatus($service, [ServiceStatus::Published]);

        return $this->moderate($service, $admin, ServiceStatus::Inactive, $this->reason($reason), 'Nonaktifkan layanan', byAdmin: true);
    }

    /** Admin mengaktifkan kembali jasa yang pernah dinonaktifkan. */
    public function reactivate(Service $service, User $admin): Service
    {
        $this->ensureStaff($admin);
        $this->ensureStatus($service, [ServiceStatus::Inactive]);

        return $this->moderate($service, $admin, ServiceStatus::Published, null, 'Aktifkan kembali layanan');
    }

    /* ---------------- internal ---------------- */

    private function moderate(Service $service, User $admin, ServiceStatus $to, ?string $reason, string $action, bool $byAdmin = false): Service
    {
        return DB::transaction(function () use ($service, $admin, $to, $reason, $action, $byAdmin) {
            $service->forceFill([
                'status' => $to,
                'rejection_reason' => $reason,
                'deactivated_by_admin' => $byAdmin,
                'moderated_by' => $admin->id,
                'moderated_at' => now(),
            ])->save();

            AuditLog::record($action, 'service', $service->id, $service->title.($reason ? ": {$reason}" : ''), null, $admin->id);

            return $service;
        });
    }

    private function validated(array $data): array
    {
        return Validator::make(Arr::only($data, array_keys(self::rules())), self::rules())->validate();
    }

    private function reason(string $reason): string
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw new BusinessRuleException('Alasan wajib diisi dengan jelas (minimal 10 karakter).');
        }

        return mb_substr($reason, 0, 255);
    }

    private function ensureStatus(Service $service, array $allowed): void
    {
        if (! in_array($service->status, $allowed, true)) {
            throw new BusinessRuleException("Aksi ini tidak bisa dilakukan pada jasa berstatus {$service->status->label()}.");
        }
    }

    private function approvedProfile(User $provider)
    {
        $profile = $provider->providerProfile;
        if (! $provider->is_active || ! $profile?->isApproved()) {
            throw new AuthorizationException('Akun provider belum aktif atau belum terverifikasi.');
        }

        return $profile;
    }

    private function ensureOwner(Service $service, User $provider): void
    {
        $profile = $this->approvedProfile($provider);
        if ($service->provider_id !== $profile->id) {
            throw new AuthorizationException('Jasa ini bukan milikmu.');
        }
    }

    private function ensureStaff(User $user): void
    {
        if (! $user->is_active || $user->role !== Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh memoderasi jasa.');
        }
    }
}
