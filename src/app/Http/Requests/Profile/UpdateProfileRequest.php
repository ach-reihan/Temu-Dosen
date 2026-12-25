<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();

        $rules = [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'no_wa' => ['nullable', 'string', 'max:20'],
        ];

        if ($user->isLecturer()) {
            $rules['nidn'] = ['nullable', 'string', 'max:20'];
            $rules['bidang_keahlian'] = ['nullable', 'string', 'max:150'];
            $rules['ruang_kerja'] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_wa.max' => 'Nomor WhatsApp maksimal 20 karakter.',
            'nidn.max' => 'NIDN maksimal 20 karakter.',
            'bidang_keahlian.max' => 'Bidang keahlian maksimal 150 karakter.',
            'ruang_kerja.max' => 'Ruang kerja maksimal 100 karakter.',
        ];
    }
}
