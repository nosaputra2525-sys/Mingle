<?php

namespace App\Models;

use App\Enums\ProviderType;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProviderProfile extends Model
{
    use SoftDeletes;

    /** provider_type dan verification_status hanya diubah Admin lewat kode eksplisit. */
    protected $fillable = ['display_name', 'bio', 'skills', 'contact', 'university', 'nim'];

    protected function casts(): array
    {
        return [
            'provider_type' => ProviderType::class,
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'skills' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'provider_id');
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class, 'provider_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'provider_id');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === VerificationStatus::Approved;
    }
}
