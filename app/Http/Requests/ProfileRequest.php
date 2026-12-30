<?php

namespace App\Http\Requests;

use App\Services\ImageUploadService;
use App\Services\ProviderProfileService;
use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ProviderProfileService::rules() + [
            'photo' => ['nullable', 'file', 'max:'.(ImageUploadService::MAX_BYTES / 1024), 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    public function attributes(): array
    {
        return ['display_name' => 'Nama tampilan', 'bio' => 'Bio', 'skills' => 'Keahlian', 'contact' => 'Kontak', 'photo' => 'Foto'];
    }

    public function messages(): array
    {
        return ['photo.max' => 'Ukuran foto maksimal 2 MB.', 'photo.mimetypes' => 'Foto harus berformat JPG, PNG, atau WebP.'];
    }
}
