<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Portofolio provider (FR-13): tambah, arsipkan, atur urutan. */
class PortfolioService
{
    public const MAX_ACTIVE = 20;

    public function __construct(private ImageUploadService $images) {}

    public function add(User $provider, array $data, UploadedFile $image): PortfolioItem
    {
        $profile = $this->profile($provider);
        $input = Validator::make($data, [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'caption' => ['nullable', 'string', 'max:255'],
            'service_id' => ['nullable', 'integer'],
        ])->validate();

        if (! empty($input['service_id']) && ! $profile->services()->whereKey($input['service_id'])->exists()) {
            throw new BusinessRuleException('Jasa yang dipilih bukan milikmu.');
        }
        if ($profile->portfolioItems()->whereNull('archived_at')->count() >= self::MAX_ACTIVE) {
            throw new BusinessRuleException('Portofolio maksimal '.self::MAX_ACTIVE.' item. Arsipkan yang lama dulu.');
        }

        return DB::transaction(function () use ($provider, $profile, $input, $image) {
            $media = $this->images->store($image, $provider, $input['title']);

            $item = new PortfolioItem(['title' => $input['title'], 'caption' => $input['caption'] ?? null, 'service_id' => $input['service_id'] ?? null]);
            $item->forceFill([
                'provider_id' => $profile->id,
                'media_id' => $media->id,
                'display_order' => (int) $profile->portfolioItems()->max('display_order') + 1,
            ])->save();

            AuditLog::record('Tambah portofolio', 'portfolio_item', $item->id, $item->title, null, $provider->id);

            return $item;
        });
    }

    public function archive(PortfolioItem $item, User $provider): PortfolioItem
    {
        $this->own($item, $provider);
        $item->forceFill(['archived_at' => now()])->save();
        AuditLog::record('Arsipkan portofolio', 'portfolio_item', $item->id, $item->title, null, $provider->id);

        return $item;
    }

    /** Geser satu posisi ke atas ('up') atau bawah ('down') di antara item aktif. */
    public function move(PortfolioItem $item, User $provider, string $direction): void
    {
        $this->own($item, $provider);

        $active = $item->provider->portfolioItems()->whereNull('archived_at')->orderBy('display_order')->orderBy('id')->get()->values();
        $i = $active->search(fn ($x) => $x->id === $item->id);
        $j = $direction === 'up' ? $i - 1 : $i + 1;
        if ($i === false || ! isset($active[$j])) {
            return;
        }

        $order = $active->pluck('id')->all();
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        DB::transaction(fn () => collect($order)->each(fn ($id, $pos) => PortfolioItem::query()->whereKey($id)->update(['display_order' => $pos + 1])));
    }

    private function profile(User $provider)
    {
        $profile = $provider->providerProfile;
        abort_unless($provider->is_active && $profile?->isApproved(), 403);

        return $profile;
    }

    private function own(PortfolioItem $item, User $provider): void
    {
        abort_unless($item->provider_id === $this->profile($provider)->id, 404);
    }
}
