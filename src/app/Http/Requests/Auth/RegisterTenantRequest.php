<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:tenants,kode'],
            'nama_tenant' => ['required', 'string', 'max:150'],
            'fakultas_institusi' => ['nullable', 'string', 'max:150'],
            'admin_nama' => ['required', 'string', 'max:100'],
            'admin_nim_nip' => ['required', 'string', 'max:30', 'unique:users,nim_nip'],
            'admin_email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'admin_no_wa' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode program studi / institusi wajib diisi.',
            'kode.max' => 'Kode maksimal 30 karakter.',
            'kode.alpha_dash' => 'Kode hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'kode.unique' => 'Kode program studi / institusi sudah terdaftar.',
            'nama_tenant.required' => 'Nama program studi / institusi wajib diisi.',
            'nama_tenant.max' => 'Nama program studi / institusi maksimal 150 karakter.',
            'fakultas_institusi.max' => 'Nama fakultas / universitas maksimal 150 karakter.',
            'admin_nama.required' => 'Nama administrator wajib diisi.',
            'admin_nama.max' => 'Nama administrator maksimal 100 karakter.',
            'admin_nim_nip.required' => 'ID / NIP administrator wajib diisi.',
            'admin_nim_nip.max' => 'ID / NIP administrator maksimal 30 karakter.',
            'admin_nim_nip.unique' => 'ID / NIP tersebut sudah terdaftar.',
            'admin_email.required' => 'Email administrator wajib diisi.',
            'admin_email.email' => 'Format email tidak valid.',
            'admin_email.unique' => 'Email administrator sudah terdaftar.',
            'admin_no_wa.max' => 'Nomor WhatsApp maksimal 20 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
