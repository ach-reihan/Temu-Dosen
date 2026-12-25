<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\LecturerProfile;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_search_lecturers_safely_including_sqli_payload(): void
    {
        $lecturer = User::factory()->lecturer()->create(['nama' => 'Dr. Budi Santoso']);
        LecturerProfile::create([
            'user_id' => $lecturer->id,
            'bidang_keahlian' => 'Keamanan Siber',
            'ruang_kerja' => 'R.302',
        ]);
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/mahasiswa/dosen?q=Keamanan')
            ->assertOk()
            ->assertSee('Dr. Budi Santoso');

        $this->actingAs($student)
            ->get("/mahasiswa/dosen?q=' OR '1'='1")
            ->assertOk()
            ->assertDontSee('Dr. Budi Santoso');
    }

    public function test_student_can_book_edit_and_delete_waiting_reservation_and_xss_is_escaped(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create();
        $schedule = Schedule::create([
            'lecturer_id' => $lecturer->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        // Book
        $this->actingAs($student)
            ->post("/mahasiswa/reservasi/{$schedule->id}", [
                'topik' => '<script>alert(1)</script> Bab 1',
                'deskripsi' => 'Konsultasi awal',
            ])
            ->assertRedirect(route('student.tickets.index'))
            ->assertSessionHas('success');

        $appointment = Appointment::firstOrFail();
        $this->assertSame(1, $appointment->no_antrean);
        $this->assertSame(Appointment::STATUS_WAITING, $appointment->status);
        $this->assertDatabaseHas('appointment_logs', [
            'appointment_id' => $appointment->id,
            'status_lama' => null,
            'status_baru' => Appointment::STATUS_WAITING,
            'changed_by' => $student->id,
        ]);

        // XSS escaped in ticket view
        $this->actingAs($student)
            ->get('/mahasiswa/tiket')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        // Polling JSON endpoint
        $this->actingAs($student)
            ->getJson('/mahasiswa/api/tiket-status')
            ->assertOk()
            ->assertJsonPath('tickets.0.ticket_number', 'A-01')
            ->assertJsonPath('tickets.0.status', Appointment::STATUS_WAITING)
            ->assertJsonPath('tickets.0.active_ahead', 0)
            ->assertJsonPath('tickets.0.estimated_time', '09:00');

        // Edit while waiting
        $this->actingAs($student)
            ->put("/mahasiswa/reservasi/{$appointment->id}", [
                'topik' => 'Review ERD Revisi',
                'deskripsi' => 'Update deskripsi',
            ])
            ->assertSessionHas('success');

        $this->assertSame('Review ERD Revisi', $appointment->fresh()->topik);

        // Delete while waiting cascades to appointment_logs
        $this->actingAs($student)
            ->delete("/mahasiswa/reservasi/{$appointment->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_logs', 0);
    }

    public function test_student_cannot_edit_or_delete_non_waiting_appointment_or_others_appointment(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();
        $schedule = Schedule::create([
            'lecturer_id' => $lecturer->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $appointment = Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $studentA->id,
            'no_antrean' => 1,
            'topik' => 'Topik Awal',
            'status' => Appointment::STATUS_APPROVED,
        ]);

        // Cross-student access returns 403
        $this->actingAs($studentB)
            ->put("/mahasiswa/reservasi/{$appointment->id}", ['topik' => 'Hack'])
            ->assertForbidden();
        $this->actingAs($studentB)
            ->delete("/mahasiswa/reservasi/{$appointment->id}")
            ->assertForbidden();
        $this->actingAs($studentB)
            ->patch("/mahasiswa/reservasi/{$appointment->id}/batal")
            ->assertForbidden();

        // Owner cannot edit or delete approved appointment
        $this->actingAs($studentA)
            ->put("/mahasiswa/reservasi/{$appointment->id}", ['topik' => 'Ubah Terlambat'])
            ->assertSessionHas('error');
        $this->actingAs($studentA)
            ->delete("/mahasiswa/reservasi/{$appointment->id}")
            ->assertSessionHas('error');
        $this->assertSame('Topik Awal', $appointment->fresh()->topik);
    }
}
