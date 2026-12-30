<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(config('mingle.reports.reasons'))],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'reporter_name' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    public function attributes(): array
    {
        return ['reason' => 'Alasan', 'description' => 'Keterangan', 'reporter_name' => 'Nama'];
    }

    public function messages(): array
    {
        return ['website.max' => 'Permintaan tidak valid.'];
    }
}
