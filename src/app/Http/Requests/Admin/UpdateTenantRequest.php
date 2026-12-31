<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'fakultas_institusi' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama program studi / institusi wajib diisi.',
            'nama.max' => 'Nama program studi / institusi maksimal 150 karakter.',
            'fakultas_institusi.max' => 'Nama fakultas / universitas maksimal 150 karakter.',
        ];
    }
}
