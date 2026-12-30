<?php

namespace App\Http\Requests;

use App\Services\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'caption' => ['nullable', 'string', 'max:255'],
            'service_id' => ['nullable', 'integer'],
            'image' => ['required', 'file', 'max:'.(ImageUploadService::MAX_BYTES / 1024), 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'Judul', 'caption' => 'Keterangan', 'image' => 'Gambar'];
    }

    public function messages(): array
    {
        return ['image.max' => 'Ukuran gambar maksimal 2 MB.', 'image.mimetypes' => 'Gambar harus berformat JPG, PNG, atau WebP.', 'image.required' => 'Pilih gambar terlebih dahulu.'];
    }
}
