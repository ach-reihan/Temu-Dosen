<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var User|null $target */
        $target = $this->route('user');

        return $actor !== null
            && $actor->isAdmin()
            && $target !== null
            && $actor->belongsToSameTenant($target);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'nama' => ['required', 'string', 'max:100'],
            'nim_nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nim_nip')->ignore($target->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($target->id)],
            'no_wa' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_LECTURER, User::ROLE_STUDENT])],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'nidn' => ['nullable', 'string', 'max:20'],
            'bidang_keahlian' => ['nullable', 'string', 'max:150'],
            'ruang_kerja' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'nim_nip.required' => 'NIM/NIP wajib diisi.',
            'nim_nip.max' => 'NIM/NIP maksimal 30 karakter.',
            'nim_nip.unique' => 'NIM/NIP sudah digunakan oleh pengguna lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran pengguna tidak valid.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'nidn.max' => 'NIDN maksimal 20 karakter.',
            'bidang_keahlian.max' => 'Bidang keahlian maksimal 150 karakter.',
            'ruang_kerja.max' => 'Ruang kerja maksimal 100 karakter.',
        ];
    }
}
