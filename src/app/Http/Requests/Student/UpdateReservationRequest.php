<?php

namespace App\Http\Requests\Student;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        return $appointment !== null && ($this->user()?->can('update', $appointment) ?? false);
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
