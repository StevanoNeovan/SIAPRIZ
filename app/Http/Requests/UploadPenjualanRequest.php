<?php
// app/Http/Requests/UploadPenjualanRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadPenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isAdministrator();
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'extensions:xlsx,xls',
                'max:10240',
            ],
            'id_marketplace' => [
                'nullable',
                'exists:marketplace,id_marketplace',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required'         => 'File Excel wajib diupload.',
            'file.file'             => 'File yang diupload tidak valid.',
            'file.extensions'       => 'File harus berformat XLSX atau XLS.',
            'file.max'              => 'Ukuran file maksimal 10MB.',
            'id_marketplace.exists' => 'Marketplace yang dipilih tidak valid.',
        ];
    }
}