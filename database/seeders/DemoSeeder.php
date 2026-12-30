<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Password demo tidak ditulis di repository (NFR-07). Urutan: SEED_PASSWORD_<ROLE> di .env, lalu
        // SEED_DEMO_PASSWORD, lalu acak per role. Yang diacak dicetak sekali di terminal.
        $generated = [];
        $password = function (Role $role) use (&$generated): string {
            if ($env = env('SEED_PASSWORD_'.strtoupper($role->value))) {
                return $env;
            }
            if ($env = env('SEED_DEMO_PASSWORD')) {
                return $env;
            }

            return $generated[$role->value] ??= Str::password(16, symbols: false);
        };

        $admin = $this->user('Admin Demo', 'rani@mingle.test', Role::Admin, $password(Role::Admin));
        $this->user('Developer Demo', 'dev@mingle.test', Role::Superadmin, $password(Role::Superadmin));
        $this->user('Customer Demo', 'alya@mingle.test', Role::Customer, $password(Role::Customer));

        $providers = [
            'aditya' => ['Provider Branding Demo', 'aditya@mingle.test', 'Institut Teknologi Bandung', '13221045', 'Mahasiswa DKV ITB. Fokus identitas visual dan konten media sosial untuk UMKM dan organisasi kampus.', ['Logo', 'Branding', 'Konten Instagram']],
            'dinda' => ['Provider Desain Demo', 'dinda@mingle.test', 'Telkom University', '1202220011', 'Desain grafis untuk poster acara dan publikasi himpunan.', ['Poster', 'Publikasi']],
            'nadia' => ['Provider Edukasi Demo', 'nadia@mingle.test', 'Institut Teknologi Bandung', '10221077', 'Asisten dosen Kalkulus dan Aljabar Linear.', ['Kalkulus', 'Aljabar Linear']],
        ];

        $profiles = [];
        foreach ($providers as $key => [$name, $email, $uni, $nim, $bio, $skills]) {
            $user = $this->user($name, $email, Role::Provider, $password(Role::Provider));
            $profile = ProviderProfile::firstOrNew(['user_id' => $user->id]);
            $profile->forceFill([
                'display_name' => $name, 'university' => $uni, 'nim' => $nim, 'bio' => $bio, 'skills' => $skills,
                'provider_type' => 'student',
                'verification_status' => VerificationStatus::Approved,
                'verified_at' => now(), 'verified_by' => $admin->id,
            ])->save();
            $profiles[$key] = $profile;
        }

        $cats = Category::pluck('id', 'slug');

        // [provider, kategori, judul, harga, satuan, hari, status, deskripsi, alasan moderasi]
        $services = [
            ['dinda', 'desain', 'Desain Poster Kreatif', 25000, 'desain', 2, 'published', 'Poster acara, seminar, dan promosi usaha. Dua kali revisi, hasil PNG dan PDF siap cetak.', null],
            ['nadia', 'edukasi', 'Les Privat Matematika', 50000, 'sesi', 1, 'published', 'Les Kalkulus dan Aljabar Linear, 90 menit per sesi di kafe sekitar Dago atau lewat video call.', null],
            ['aditya', 'desain', 'Desain Logo & Identitas Brand', 450000, 'paket', 7, 'published', 'Logo utama, variasi, palet warna, tipografi, dan panduan satu halaman. Tiga ronde revisi.', null],
            ['aditya', 'desain', 'Desain Konten Instagram', 350000, 'paket', 5, 'published', '12 template feed dan 6 story yang konsisten dengan brand kamu.', null],
            ['aditya', 'desain', 'Desain Merchandise Kaos Organisasi', 200000, 'desain', 5, 'pending', 'Desain kaos angkatan atau himpunan, termasuk mockup depan dan belakang.', null],
            ['nadia', 'edukasi', 'Pendampingan Skripsi Bab 1–3', 80000, 'sesi', 2, 'revision', 'Saya kerjakan bab 1 sampai 3 skripsi kamu sampai selesai.', 'Layanan harus berupa konsultasi dan pendampingan, bukan mengerjakan skripsi pelanggan.'],
        ];

        foreach ($services as [$p, $cat, $title, $price, $unit, $days, $status, $desc, $reason]) {
            $s = Service::firstOrNew(['provider_id' => $profiles[$p]->id, 'title' => $title]);
            $s->forceFill([
                'category_id' => $cats[$cat], 'price' => $price, 'unit' => $unit, 'estimated_days' => $days,
                'description' => $desc, 'status' => ServiceStatus::from($status), 'rejection_reason' => $reason,
                'moderated_by' => $status === 'pending' ? null : $admin->id,
                'moderated_at' => $status === 'pending' ? null : now(),
            ])->save();
        }

        foreach ([
            ['aditya', 'Identitas Kedai Kopi Sudut', 'Logo, palet warna, dan label gelas.'],
            ['aditya', 'Feed Instagram Toko Tanaman', '12 template dengan grid bergantian.'],
            ['dinda', 'Poster Seminar Nasional', 'Tipografi besar, tiga warna.'],
            ['nadia', 'Catatan Kalkulus Integral', 'Contoh latihan soal bertahap.'],
        ] as $i => [$p, $title, $caption]) {
            $item = \App\Models\PortfolioItem::firstOrNew(['provider_id' => $profiles[$p]->id, 'title' => $title]);
            $item->forceFill(['caption' => $caption, 'display_order' => $i + 1])->save();
        }

        foreach (['admin', 'superadmin', 'provider', 'customer'] as $role) {
            $this->command?->line(sprintf('  %-11s %s', $role, isset($generated[$role]) ? $generated[$role].'  (diacak, catat sekarang)' : 'dari .env'));
        }
        $this->command?->info('Akun demo (@mingle.test): password per role di atas.');
    }

    private function user(string $name, string $email, Role $role, string $password): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name, 'role' => $role, 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $user->password = $password;
        $user->save();

        return $user;
    }
}
