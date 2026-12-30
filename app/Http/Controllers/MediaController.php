<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Models\Media;
use App\Models\PortfolioItem;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Menyajikan gambar dari disk privat. Hanya gambar yang memang tampil publik (atau milik sendiri) yang bisa diambil. */
class MediaController extends Controller
{
    public function show(Request $request, Media $media): Response
    {
        abort_unless($this->visible($media, $request), 404);
        abort_unless(in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function visible(Media $media, Request $request): bool
    {
        $user = $request->user();
        if ($user && ($user->isStaff() || $media->uploaded_by === $user->id)) {
            return true;
        }

        $publicProvider = fn ($q) => $q->where('verification_status', VerificationStatus::Approved->value)
            ->whereHas('user', fn ($u) => $u->where('is_active', true));

        return ProviderProfile::query()->where('photo_media_id', $media->id)->where($publicProvider)->exists()
            || PortfolioItem::query()->where('media_id', $media->id)->whereNull('archived_at')->whereHas('provider', $publicProvider)->exists();
    }
}
