<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Media;
use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Unggahan gambar yang aman (SRS 14.4, NFR-06):
 *  1. jenis file ditentukan dari ISI file (finfo), bukan nama atau Content-Type kiriman klien;
 *  2. hanya JPEG, PNG, WebP (SVG dan dokumen ditolak);
 *  3. gambar di-decode lalu di-encode ULANG dengan GD, sehingga metadata, EXIF, dan kode tersisip hilang;
 *  4. nama file diacak, disimpan di disk privat (di luar folder publik), disajikan lewat MediaController.
 */
class ImageUploadService
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_PIXELS = 20_000_000;

    private const MAX_EDGE = 1600;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function store(UploadedFile $file, User $uploader, ?string $alt = null): Media
    {
        if (! $file->isValid() || ! is_file((string) $file->getRealPath())) {
            throw new BusinessRuleException('Unggahan gagal. Coba lagi.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new BusinessRuleException('Ukuran gambar maksimal 2 MB.');
        }

        $path = (string) $file->getRealPath();
        $mime = @(new finfo(FILEINFO_MIME_TYPE))->file($path) ?: null;
        if (! $mime || ! isset(self::TYPES[$mime])) {
            throw new BusinessRuleException('Format tidak didukung. Gunakan JPG, PNG, atau WebP.');
        }

        $info = @getimagesize($path);
        if (! $info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new BusinessRuleException('Gambar rusak atau resolusinya terlalu besar.');
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
        };
        if (! $source) {
            throw new BusinessRuleException('Gambar tidak bisa dibaca.');
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        if (max($w, $h) > self::MAX_EDGE) {
            $scale = self::MAX_EDGE / max($w, $h);
            $resized = imagescale($source, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
            if ($resized) {
                $source = $resized;
            }
        }

        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($source, null, 85),
            'image/png' => imagepng($source, null, 6),
            'image/webp' => imagewebp($source, null, 85),
        };
        $bytes = (string) ob_get_clean();
        if ($bytes === '') {
            throw new BusinessRuleException('Gambar tidak bisa diproses.');
        }

        $stored = 'media/'.date('Y/m').'/'.Str::random(40).'.'.self::TYPES[$mime];
        Storage::disk('local')->put($stored, $bytes);

        $media = new Media(['original_name' => $this->cleanName($file->getClientOriginalName()), 'disk' => 'local', 'path' => $stored, 'mime_type' => $mime, 'size' => strlen($bytes), 'alt_text' => $alt !== null ? mb_substr(trim($alt), 0, 200) : null]);
        $media->uploaded_by = $uploader->id;
        $media->save();

        return $media;
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }

    private function cleanName(string $name): string
    {
        $name = preg_replace('/[^\p{L}\p{N}._ -]/u', '', basename($name)) ?? '';

        return mb_substr($name !== '' ? $name : 'gambar', 0, 120);
    }
}
