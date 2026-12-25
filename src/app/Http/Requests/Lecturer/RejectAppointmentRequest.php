<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class RejectAppointmentRequest extends FormRequest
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
            'catatan_dosen' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_dosen.required' => 'Alasan penolakan wajib diisi.',
            'catatan_dosen.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }
}
