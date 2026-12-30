<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Aktivasi akun dan perubahan role dengan pengaman "jangan sampai kehilangan satu-satunya admin" (FR-20, FR-29). */
class AccountService
{
    public function setActive(User $target, bool $active, User $actor): User
    {
        $this->ensureStaff($actor);

        if ($actor->role === Role::Admin && ! in_array($target->role, [Role::Customer, Role::Provider], true)) {
            throw new AuthorizationException('Admin hanya mengelola akun customer dan provider.');
        }
        if ($actor->is($target) && ! $active) {
            throw new BusinessRuleException('Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }

        return DB::transaction(function () use ($target, $active, $actor) {
            if (! $active && in_array($target->role, [Role::Admin, Role::Superadmin], true)) {
                $this->ensureNotLast($target);
            }
            $target->forceFill(['is_active' => $active])->save();
            AuditLog::record($active ? 'Aktifkan akun' : 'Nonaktifkan akun', 'user', $target->id, "{$target->name} ({$target->role->value})", null, $actor->id);

            return $target;
        });
    }

    public function changeRole(User $target, Role $to, User $actor): User
    {
        if (! $actor->is_active || $actor->role !== Role::Superadmin) {
            throw new AuthorizationException('Hanya Superadmin yang boleh mengubah role.');
        }
        if ($actor->is($target)) {
            throw new BusinessRuleException('Kamu tidak bisa mengubah role akunmu sendiri.');
        }
        if ($target->role === Role::Provider || $to === Role::Provider) {
            throw new BusinessRuleException('Role provider dibuat lewat proses onboarding, bukan lewat perubahan role.');
        }
        if ($target->role === $to) {
            return $target;
        }

        return DB::transaction(function () use ($target, $to, $actor) {
            $from = $target->role;
            if (in_array($from, [Role::Admin, Role::Superadmin], true)) {
                $this->ensureNotLast($target);
            }
            $target->forceFill(['role' => $to])->save();
            AuditLog::record('Ubah role', 'user', $target->id, "{$target->name}: {$from->value} → {$to->value}", null, $actor->id);

            return $target;
        });
    }

    private function ensureNotLast(User $target): void
    {
        $others = User::query()->where('role', $target->role->value)->where('is_active', true)->whereKeyNot($target->id)->count();
        if ($others === 0) {
            throw new BusinessRuleException("Ini satu-satunya akun {$target->role->label()} yang aktif. Buat akun {$target->role->label()} lain dulu.");
        }
    }

    private function ensureStaff(User $user): void
    {
        if (! $user->is_active || ! $user->isStaff()) {
            throw new AuthorizationException('Hanya staf yang boleh mengelola akun.');
        }
    }
}
