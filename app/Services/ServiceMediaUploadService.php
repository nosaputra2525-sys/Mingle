<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Media;
use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Stores a service image or a small MP4/WebM video on the private media disk. */
class ServiceMediaUploadService
{
    public const MAX_VIDEO_BYTES = 50 * 1024 * 1024;

    private const VIDEO_TYPES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
        'video/x-m4v' => 'm4v',
    ];

    public function __construct(private ImageUploadService $images) {}

    public function store(UploadedFile $file, User $uploader, ?string $alt = null): Media
    {
        if (! $file->isValid() || ! is_file((string) $file->getRealPath())) {
            throw new BusinessRuleException('Unggahan gagal. Coba lagi.');
        }

        $mime = @(new finfo(FILEINFO_MIME_TYPE))->file((string) $file->getRealPath()) ?: null;
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $this->images->store($file, $uploader, $alt);
        }

        if (! isset(self::VIDEO_TYPES[$mime])) {
            throw new BusinessRuleException('Format tidak didukung. Gunakan JPG, PNG, WebP, MP4, atau WebM.');
        }
        if ($file->getSize() > self::MAX_VIDEO_BYTES) {
            throw new BusinessRuleException('Ukuran video maksimal 50 MB.');
        }

        $extension = self::VIDEO_TYPES[$mime];
        $storedPath = 'media/'.date('Y/m').'/'.Str::random(40).'.'.$extension;
        if (! $file->storeAs(dirname($storedPath), basename($storedPath), 'local')) {
            throw new BusinessRuleException('Video gagal disimpan. Coba lagi.');
        }

        try {
            $name = preg_replace('/[^\p{L}\p{N}._ -]/u', '', basename($file->getClientOriginalName())) ?: 'video.'.$extension;
            $media = new Media([
                'original_name' => mb_substr($name, 0, 120),
                'disk' => 'local',
                'path' => $storedPath,
                'mime_type' => $mime,
                'size' => (int) $file->getSize(),
                'alt_text' => $alt !== null ? mb_substr(trim($alt), 0, 200) : null,
            ]);
            $media->uploaded_by = $uploader->id;
            $media->save();

            return $media;
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            throw $exception;
        }
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }
}
