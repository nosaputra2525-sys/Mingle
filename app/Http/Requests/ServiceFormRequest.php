<?php

namespace App\Http\Requests;

use App\Services\ServiceModerationService;
use Illuminate\Foundation\Http\FormRequest;

class ServiceFormRequest extends FormRequest
{
    /** Kepemilikan dicek SEBELUM validasi: jasa milik provider lain selalu 404, apa pun isi formulirnya. */
    public function authorize(): bool
    {
        if ($id = $this->route('id')) {
            abort_unless($this->user()->providerProfile?->services()->whereKey($id)->exists(), 404);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
            'unit' => trim((string) $this->input('unit')),
        ]);
    }

    public function rules(): array
    {
        return ServiceModerationService::rules();
    }

    public function attributes(): array
    {
        return ['category_id' => 'Kategori', 'title' => 'Judul', 'description' => 'Deskripsi', 'unit' => 'Satuan', 'price' => 'Harga', 'estimated_days' => 'Estimasi'];
    }
}
