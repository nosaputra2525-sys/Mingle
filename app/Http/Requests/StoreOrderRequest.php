<?php

namespace App\Http\Requests;

use App\Services\OrderService;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
            'customer_email' => mb_strtolower(trim((string) $this->input('customer_email'))),
            'customer_contact' => trim((string) $this->input('customer_contact')),
            'job_details' => trim((string) $this->input('job_details')),
        ]);
    }

    /** Aturan sama persis dengan OrderService, ditambah honeypot anti-bot (kolom "website" harus kosong). */
    public function rules(): array
    {
        return OrderService::rules() + ['website' => ['nullable', 'max:0']];
    }

    public function messages(): array
    {
        return ['website.max' => 'Permintaan tidak valid.'];
    }
}
