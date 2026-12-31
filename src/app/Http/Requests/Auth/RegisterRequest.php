<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')->where('is_active', true)],
            'nama' => ['required', 'string', 'max:100'],
            'nim_nip' => ['required', 'string', 'max:30', 'unique:users,nim_nip'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'no_wa' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tenant_id.required' => 'Program studi / institusi wajib dipilih.',
            'tenant_id.integer' => 'Pilihan program studi / institusi tidak valid.',
            'tenant_id.exists' => 'Program studi / institusi tidak ditemukan atau sedang nonaktif.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'nim_nip.required' => 'NIM wajib diisi.',
            'nim_nip.max' => 'NIM maksimal 30 karakter.',
            'nim_nip.unique' => 'NIM sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_wa.max' => 'Nomor WhatsApp maksimal 20 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
