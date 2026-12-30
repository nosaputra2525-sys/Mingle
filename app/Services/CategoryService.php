<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Kategori jasa dinamis (FR-26, FR-34). Kategori nonaktif otomatis menyembunyikan jasanya dari katalog. */
class CategoryService
{
    public static function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:80', Rule::unique('categories', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
        ];
    }

    public function create(User $admin, array $data): Category
    {
        $this->ensureAdmin($admin);
        $input = Validator::make($data, self::rules())->validate();

        $category = new Category(['name' => trim($input['name']), 'description' => $input['description'] ?? null, 'sort_order' => $input['sort_order'] ?? 0, 'is_active' => true]);
        $category->slug = $this->uniqueSlug($category->name);
        $category->save();
        AuditLog::record('Buat kategori', 'category', $category->id, $category->name, null, $admin->id);

        return $category;
    }

    public function update(Category $category, User $admin, array $data): Category
    {
        $this->ensureAdmin($admin);
        $input = Validator::make($data, self::rules($category->id))->validate();

        // Slug sengaja tidak berubah agar tautan katalog yang sudah beredar tetap berlaku.
        $category->fill(['name' => trim($input['name']), 'description' => $input['description'] ?? null, 'sort_order' => $input['sort_order'] ?? $category->sort_order])->save();
        AuditLog::record('Ubah kategori', 'category', $category->id, $category->name, null, $admin->id);

        return $category;
    }

    public function toggle(Category $category, User $admin): Category
    {
        $this->ensureAdmin($admin);
        $category->forceFill(['is_active' => ! $category->is_active])->save();
        AuditLog::record($category->is_active ? 'Aktifkan kategori' : 'Nonaktifkan kategori', 'category', $category->id, $category->name, null, $admin->id);

        return $category;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        for ($i = 2; Category::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    private function ensureAdmin(User $user): void
    {
        if (! $user->is_active || $user->role !== \App\Enums\Role::Admin) {
            throw new AuthorizationException('Hanya Admin yang boleh mengelola kategori.');
        }
    }
}
