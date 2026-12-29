<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UploadNocRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'noc_file' => ['required', 'file', 'mimes:jpg,jpeg,pdf', 'max:800'],
        ];
    }

    public function messages(): array
    {
        return [
            'noc_file.mimes' => 'Only JPEG images or PDF documents are allowed for NOC upload.',
            'noc_file.max'   => 'NOC file size must not exceed 800 KB.',
        ];
    }
}