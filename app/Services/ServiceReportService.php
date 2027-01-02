<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\ServiceReport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Pelaporan layanan (FR-37, 14.8). Identitas pelapor tidak pernah dibuka ke provider/publik. */
class ServiceReportService
{
    public function report(Service $service, ?string $name, string $reason, string $description, string $ip): ServiceReport
    {
        if (! in_array($reason, config('mingle.reports.reasons'), true)) {
            throw new BusinessRuleException('Alasan laporan tidak valid.');
        }
        $description = trim($description);
        if (mb_strlen($description) < 10) {
            throw new BusinessRuleException('Jelaskan laporanmu minimal 10 karakter.');
        }
        if (! $service->isOrderable()) {
            throw new BusinessRuleException('Jasa ini tidak tersedia.');
        }

        // HMAC dari IP: cukup untuk anti-spam, tanpa menyimpan IP mentah.
        $hash = hash_hmac('sha256', $ip, (string) config('app.key'));

        $recent = ServiceReport::query()->where('reporter_hash', $hash)->where('created_at', '>=', now()->subHour())->count();
        if ($recent >= (int) config('mingle.reports.max_per_hour')) {
            throw new BusinessRuleException('Terlalu banyak laporan dalam waktu singkat. Coba lagi nanti.');
        }
        $dup = ServiceReport::query()->where('reporter_hash', $hash)->where('service_id', $service->id)
            ->whereIn('status', [ReportStatus::Pending->value, ReportStatus::Reviewing->value])->exists();
        if ($dup) {
            throw new BusinessRuleException('Laporanmu untuk jasa ini sudah menunggu ditinjau.');
        }

        $report = new ServiceReport(['reporter_name' => $name !== null && trim($name) !== '' ? mb_substr(trim($name), 0, 100) : null, 'reason' => $reason, 'description' => mb_substr($description, 0, 2000)]);
        $report->forceFill(['service_id' => $service->id, 'reporter_hash' => $hash, 'status' => ReportStatus::Pending])->save();

        AuditLog::record('Laporkan layanan', 'service_report', $report->id, "Laporan untuk jasa #{$service->id}: {$reason}", 'Pelapor anonim');

        return $report;
    }

    /** Admin menangani laporan; bila terbukti melanggar, jasa dapat langsung dinonaktifkan. */
    public function handle(ServiceReport $report, User $admin, ReportStatus $to, string $note, bool $deactivateService = false): ServiceReport
    {
        if (! $admin->is_active || $admin->role !== Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh menangani laporan.');
        }

        $allowed = match ($report->status) {
            ReportStatus::Pending => [ReportStatus::Reviewing, ReportStatus::Resolved, ReportStatus::Rejected],
            ReportStatus::Reviewing => [ReportStatus::Resolved, ReportStatus::Rejected],
            default => [],
        };
        if (! in_array($to, $allowed, true)) {
            throw new BusinessRuleException('Status laporan tidak bisa diubah ke '.$to->label().'.');
        }
        $note = trim($note);
        if ($to !== ReportStatus::Reviewing && mb_strlen($note) < 10) {
            throw new BusinessRuleException('Catatan penanganan wajib diisi (minimal 10 karakter).');
        }
        if ($deactivateService && $to !== ReportStatus::Resolved) {
            throw new BusinessRuleException('Jasa hanya dinonaktifkan saat laporan ditandai ditindak.');
        }

        return DB::transaction(function () use ($report, $admin, $to, $note, $deactivateService) {
            if ($deactivateService) {
                app(ServiceModerationService::class)->deactivate($report->service, $admin, 'Laporan terbukti: '.$note);
            }

            $report->forceFill([
                'status' => $to,
                'handled_by' => $admin->id,
                $to === ReportStatus::Reviewing ? 'admin_note' : 'resolution_note' => $note ?: null,
            ])->save();

            AuditLog::record('Tangani laporan layanan', 'service_report', $report->id, "{$to->label()}".($deactivateService ? ', jasa dinonaktifkan' : ''), null, $admin->id);

            return $report;
        });
    }
}
