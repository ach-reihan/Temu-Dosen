<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Appointment;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Schedule|null $schedule */
        $schedule = $this->route('schedule');

        return $schedule !== null && ($this->user()?->can('update', $schedule) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:100'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:180'],
            'kuota' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', Rule::in([Schedule::STATUS_ACTIVE, Schedule::STATUS_CLOSED])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal jadwal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus JJ:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus JJ:MM.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
            'lokasi.required' => 'Lokasi pertemuan wajib diisi.',
            'lokasi.max' => 'Lokasi pertemuan maksimal 100 karakter.',
            'durasi_menit.required' => 'Durasi per mahasiswa wajib diisi.',
            'durasi_menit.integer' => 'Durasi harus berupa angka bulat.',
            'durasi_menit.min' => 'Durasi minimal 1 menit.',
            'kuota.required' => 'Kuota mahasiswa wajib diisi.',
            'kuota.integer' => 'Kuota harus berupa angka bulat.',
            'kuota.min' => 'Kuota minimal 1 mahasiswa.',
            'status.required' => 'Status jadwal wajib dipilih.',
            'status.in' => 'Status jadwal tidak valid.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $start = Carbon::createFromFormat('H:i', $this->input('jam_mulai'));
                $end = Carbon::createFromFormat('H:i', $this->input('jam_selesai'));
                $windowMinutes = $start->diffInMinutes($end, false);
                $quota = (int) $this->input('kuota');
                $requiredMinutes = $quota * ((int) $this->input('durasi_menit'));

                if ($requiredMinutes > $windowMinutes) {
                    $validator->errors()->add(
                        'kuota',
                        "Total durasi ({$requiredMinutes} menit) melebihi rentang waktu jadwal ({$windowMinutes} menit).",
                    );
                }

                /** @var Schedule $schedule */
                $schedule = $this->route('schedule');
                $usedQuota = Appointment::where('schedule_id', $schedule->id)
                    ->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES)
                    ->count();

                if ($quota < $usedQuota) {
                    $validator->errors()->add(
                        'kuota',
                        "Kuota tidak boleh lebih kecil dari jumlah pengajuan aktif/selesai ({$usedQuota}).",
                    );
                }
            },
        ];
    }
}
