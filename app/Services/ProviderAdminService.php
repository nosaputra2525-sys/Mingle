<?php

namespace App\Services;

use App\Enums\ProviderType;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Onboarding provider oleh Admin (FR-09, FR-19, FR-20; SRS 2.2). Provider tidak mendaftar sendiri. */
class ProviderAdminService
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'provider_type' => ['required', Rule::in(array_column(ProviderType::cases(), 'value'))],
            'university' => ['nullable', 'string', 'max:150'],
            'nim' => ['nullable', 'string', 'max:30'],
            'skills' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** Catat calon provider dari Google Form. Akun nonaktif dan password acak sampai disetujui. */
    public function register(User $admin, array $data): ProviderProfile
    {
        $this->ensureAdmin($admin);
        $data['email'] = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $input = Validator::make($data, self::rules())->validate();

        return DB::transaction(function () use ($admin, $input) {
            $user = new User(['name' => $input['name'], 'email' => $input['email']]);
            $user->password = Str::random(48);
            $user->forceFill(['role' => Role::Provider, 'is_active' => false])->save();

            $profile = new ProviderProfile(['display_name' => $input['name'], 'university' => $input['university'] ?? null, 'nim' => $input['nim'] ?? null,
                'skills' => collect(explode(',', (string) ($input['skills'] ?? '')))->map(fn ($s) => mb_substr(trim(strip_tags($s)), 0, 30))->filter()->take(8)->values()->all()]);
            $profile->forceFill(['user_id' => $user->id, 'provider_type' => ProviderType::from($input['provider_type']), 'verification_status' => VerificationStatus::Pending])->save();

            AuditLog::record('Catat calon provider', 'provider_profile', $profile->id, $input['name'], null, $admin->id);

            return $profile;
        });
    }

    /** Setujui: akun aktif dan provider menerima tautan untuk membuat password sendiri. */
    public function approve(ProviderProfile $profile, User $admin): ProviderProfile
    {
        $this->ensureAdmin($admin);
        if (! in_array($profile->verification_status, [VerificationStatus::Pending, VerificationStatus::Rejected], true)) {
            throw new BusinessRuleException('Provider ini sudah terverifikasi.');
        }

        DB::transaction(function () use ($profile, $admin) {
            $profile->forceFill(['verification_status' => VerificationStatus::Approved, 'verified_at' => now(), 'verified_by' => $admin->id, 'rejection_reason' => null])->save();
            $user = $profile->user;
            $user->forceFill(['is_active' => true, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            AuditLog::record('Setujui provider', 'provider_profile', $profile->id, $profile->display_name, null, $admin->id);
        });

        Password::sendResetLink(['email' => $profile->user->email]);

        return $profile;
    }

    public function reject(ProviderProfile $profile, User $admin, string $reason): ProviderProfile
    {
        $this->ensureAdmin($admin);
        $reason = trim($reason);
        if ($profile->verification_status !== VerificationStatus::Pending) {
            throw new BusinessRuleException('Hanya calon provider yang menunggu validasi yang bisa ditolak.');
        }
        if (mb_strlen($reason) < 10) {
            throw new BusinessRuleException('Alasan penolakan wajib diisi (minimal 10 karakter).');
        }

        $profile->forceFill(['verification_status' => VerificationStatus::Rejected, 'rejection_reason' => mb_substr($reason, 0, 255)])->save();
        AuditLog::record('Tolak provider', 'provider_profile', $profile->id, "{$profile->display_name}: {$reason}", null, $admin->id);

        return $profile;
    }

    private function ensureAdmin(User $user): void
    {
        if (! $user->is_active || $user->role !== Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh memvalidasi provider.');
        }
    }
}
