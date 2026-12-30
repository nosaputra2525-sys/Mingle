<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Support\Portal;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Cek kredensial untuk satu portal. Salah password, akun tidak ada, dan salah portal
     * menghasilkan pesan yang SAMA agar akun tidak bisa ditebak (user enumeration).
     */
    public function authenticate(string $portal): User
    {
        $this->ensureIsNotRateLimited($portal);

        $user = User::query()->where('email', $this->input('email'))->first();

        // Selalu jalankan satu verifikasi hash agar waktu respons tidak membocorkan keberadaan akun.
        static $dummy = null;
        $dummy ??= Hash::make('dummy-timing-equalizer');
        $passwordOk = Hash::check((string) $this->input('password'), $user?->password ?? $dummy);

        if (! $user || ! $passwordOk || ! in_array($user->role, Portal::roles($portal), true)) {
            RateLimiter::hit($this->throttleKey($portal), 60);
            RateLimiter::hit($this->emailKey($portal), 3600);

            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if (! $user->is_active || ($user->role === Role::Provider && ! $user->providerProfile?->isApproved())) {
            throw ValidationException::withMessages(['email' => 'Akun belum aktif atau sedang dinonaktifkan. Hubungi Admin MINGLE.']);
        }

        RateLimiter::clear($this->throttleKey($portal));

        return $user;
    }

    private function ensureIsNotRateLimited(string $portal): void
    {
        $perEmail = RateLimiter::tooManyAttempts($this->emailKey($portal), (int) config('mingle.login.max_per_email_hour'));
        if (! $perEmail && ! RateLimiter::tooManyAttempts($this->throttleKey($portal), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));
        $seconds = RateLimiter::availableIn($perEmail ? $this->emailKey($portal) : $this->throttleKey($portal));

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    /** Kunci tanpa IP: menahan penebakan password ke satu akun dari banyak IP sekaligus. */
    private function emailKey(string $portal): string
    {
        return 'email:'.hash('sha256', $this->input('email').'|'.$portal);
    }

    private function throttleKey(string $portal): string
    {
        return hash('sha256', $this->input('email').'|'.$this->ip().'|'.$portal);
    }
}
