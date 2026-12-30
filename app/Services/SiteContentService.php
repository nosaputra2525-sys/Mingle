<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;

/** Konten landing page, kontak, dan footer (FR-27). Hanya nilai non-rahasia (SRS 6.14). */
class SiteContentService
{
    public const KEYS = [
        'landing.badge' => ['string', 'max:120'],
        'landing.title' => ['required', 'string', 'max:100'],
        'landing.title_accent' => ['nullable', 'string', 'max:60'],
        'landing.description' => ['nullable', 'string', 'max:300'],
        'contact.email' => ['nullable', 'email', 'max:150'],
        'social.instagram' => ['nullable', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
        'social.tiktok' => ['nullable', 'regex:/^@?[A-Za-z0-9._]{1,30}$/'],
        'footer.text' => ['nullable', 'string', 'max:150'],
        'provider.form_url' => ['nullable', 'url:https', 'max:300'],
    ];

    /** Nama field form memakai garis bawah (landing_badge) karena titik diperlakukan Laravel sebagai notasi array. */
    public static function formKey(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    public function update(User $admin, array $data): void
    {
        if (! $admin->is_active || $admin->role !== \App\Enums\Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh mengubah konten situs.');
        }

        $rules = [];
        foreach (self::KEYS as $key => $rule) {
            $rules[self::formKey($key)] = $rule;
        }
        $input = Validator::make($data, $rules)->validate();

        foreach (self::KEYS as $key => $_) {
            $value = $input[self::formKey($key)] ?? null;
            SiteSetting::put($key, is_string($value) ? trim($value) : $value);
        }
        AuditLog::record('Ubah konten situs', 'site_settings', null, 'Landing page, kontak, dan footer diperbarui', null, $admin->id);
    }
}
