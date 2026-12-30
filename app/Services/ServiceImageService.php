<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class ServiceImageService
{
    public function __construct(private ImageUploadService $images) {}

    public function replace(Service $service, User $uploader, UploadedFile $image): void
    {
        $previous = $service->media;
        $media = $this->images->store($image, $uploader, $service->title);

        $service->forceFill(['media_id' => $media->id])->save();

        if ($previous) {
            $this->images->delete($previous);
        }
    }
}
