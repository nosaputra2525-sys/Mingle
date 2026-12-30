<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Service extends Model
{
    use SoftDeletes;

    /** status, moderasi, dan flag admin diubah lewat kode server eksplisit, bukan input form. */
    protected $fillable = ['category_id', 'title', 'description', 'unit', 'price', 'estimated_days'];

    protected function casts(): array
    {
        return [
            'status' => ServiceStatus::class,
            'price' => 'integer',
            'deactivated_by_admin' => 'boolean',
            'moderated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Service $service) {
            $service->slug ??= Str::slug($service->title).'-'.Str::lower(Str::random(5));
        });
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ServiceReport::class);
    }

    /**
     * Satu-satunya definisi "jasa yang boleh tampil dan dipesan" (SRS 14.7).
     * Katalog, detail, dan pembuatan order wajib memakai scope ini.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ServiceStatus::Published->value)
            ->whereHas('category', fn (Builder $c) => $c->where('is_active', true))
            ->whereHas('provider', fn (Builder $p) => $p
                ->where('verification_status', VerificationStatus::Approved->value)
                ->whereHas('user', fn (Builder $u) => $u->where('is_active', true)));
    }

    public function scopeWithStats(Builder $query): Builder
    {
        return $query->withAvg('reviews', 'rating')->withCount('reviews');
    }

    public static function findPublishedBySlug(string $slug): self
    {
        return static::query()->published()->where('slug', $slug)->firstOrFail();
    }

    public function isOrderable(): bool
    {
        return static::published()->whereKey($this->getKey())->exists();
    }
}
