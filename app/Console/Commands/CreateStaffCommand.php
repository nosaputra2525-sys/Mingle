<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Membuat akun Admin/Superadmin untuk produksi. Password diminta lewat terminal (tersembunyi), tidak lewat argumen atau file. */
class CreateStaffCommand extends Command
{
    protected $signature = 'mingle:buat-admin {--role=admin : admin atau superadmin} {--name= : nama lengkap} {--email= : email}';

    protected $description = 'Buat akun Admin atau Superadmin (password diminta secara interaktif)';

    public function handle(): int
    {
        $role = Role::tryFrom((string) $this->option('role'));
        if (! in_array($role, [Role::Admin, Role::Superadmin], true)) {
            $this->error('Opsi --role harus admin atau superadmin.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Nama lengkap');
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Email'))));

        $v = Validator::make(['name' => $name, 'email' => $email], ['name' => ['required', 'string', 'min:3', 'max:100'], 'email' => ['required', 'email', 'max:255', 'unique:users,email']]);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimal 12 karakter, huruf besar-kecil, angka, simbol)');
        if ($password !== (string) $this->secret('Ulangi password')) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }
        $rule = Password::min(12)->mixedCase()->numbers()->symbols();
        $v = Validator::make(['password' => $password], ['password' => [app()->isProduction() ? $rule->uncompromised() : $rule]]);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email]);
        $user->password = $password;
        $user->forceFill(['role' => $role, 'is_active' => true, 'email_verified_at' => now()])->save();
        AuditLog::record('Buat akun staf', 'user', $user->id, "{$name} ({$role->value}) dibuat lewat konsol", 'Konsol');

        $this->info("Akun {$role->label()} dibuat: {$email}");

        return self::SUCCESS;
    }
}
