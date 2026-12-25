<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'topik' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'topik.required' => 'Topik bimbingan wajib diisi.',
            'topik.max' => 'Topik bimbingan maksimal 150 karakter.',
            'deskripsi.max' => 'Deskripsi singkat maksimal 1500 karakter.',
        ];
    }
}
