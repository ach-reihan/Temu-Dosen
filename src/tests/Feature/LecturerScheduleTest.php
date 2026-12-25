<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturerScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_can_crud_own_schedule(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        // Create
        $this->actingAs($lecturer)
            ->post('/dosen/jadwal', [
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'lokasi' => 'R.204',
                'durasi_menit' => 15,
                'kuota' => 6,
            ])
            ->assertRedirect(route('lecturer.schedules.index'))
            ->assertSessionHas('success');

        $schedule = Schedule::firstOrFail();
        $this->assertSame($lecturer->id, $schedule->lecturer_id);
        $this->assertSame(Schedule::STATUS_ACTIVE, $schedule->status);

        // Read
        $this->actingAs($lecturer)
            ->get('/dosen/jadwal')
            ->assertOk()
            ->assertSee('R.204');

        // Update
        $this->actingAs($lecturer)
            ->put("/dosen/jadwal/{$schedule->id}", [
                'tanggal' => now()->addDays(2)->toDateString(),
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'lokasi' => 'R.207',
                'durasi_menit' => 20,
                'kuota' => 5,
                'status' => Schedule::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('lecturer.schedules.index'))
            ->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('R.207', $schedule->lokasi);
        $this->assertSame(5, $schedule->kuota);

        // Delete (no appointments yet)
        $this->actingAs($lecturer)
            ->delete("/dosen/jadwal/{$schedule->id}")
            ->assertRedirect(route('lecturer.schedules.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_schedule_validation_rejects_quota_exceeding_time_window(): void
    {
        $lecturer = User::factory()->lecturer()->create();

        $this->actingAs($lecturer)
            ->from('/dosen/jadwal')
            ->post('/dosen/jadwal', [
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
                'lokasi' => 'R.204',
                'durasi_menit' => 15,
                'kuota' => 5, // 75 > 60
            ])
            ->assertRedirect('/dosen/jadwal')
            ->assertSessionHasErrors(['kuota']);
    }

    public function test_deleting_schedule_with_appointments_is_blocked_but_can_be_closed(): void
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

        Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'no_antrean' => 1,
            'topik' => 'Bimbingan Awal',
            'status' => Appointment::STATUS_WAITING,
        ]);

        $this->actingAs($lecturer)
            ->delete("/dosen/jadwal/{$schedule->id}")
            ->assertRedirect(route('lecturer.schedules.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id]);

        $this->actingAs($lecturer)
            ->patch("/dosen/jadwal/{$schedule->id}/tutup")
            ->assertRedirect(route('lecturer.schedules.index'))
            ->assertSessionHas('success');

        $this->assertSame(Schedule::STATUS_CLOSED, $schedule->fresh()->status);
    }

    public function test_lecturer_cannot_modify_or_delete_another_lecturers_schedule(): void
    {
        $owner = User::factory()->lecturer()->create();
        $other = User::factory()->lecturer()->create();
        $schedule = Schedule::create([
            'lecturer_id' => $owner->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $this->actingAs($other)
            ->put("/dosen/jadwal/{$schedule->id}", [
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'lokasi' => 'Hijacked',
                'durasi_menit' => 15,
                'kuota' => 4,
                'status' => Schedule::STATUS_ACTIVE,
            ])
            ->assertForbidden();

        $this->actingAs($other)
            ->patch("/dosen/jadwal/{$schedule->id}/tutup")
            ->assertForbidden();

        $this->actingAs($other)
            ->delete("/dosen/jadwal/{$schedule->id}")
            ->assertForbidden();
    }
}
