<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class CompleteAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        return $appointment !== null && ($this->user()?->can('manageQueue', $appointment) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'catatan_dosen' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_dosen.max' => 'Catatan bimbingan maksimal 2000 karakter.',
        ];
    }
}
