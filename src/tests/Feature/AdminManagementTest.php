<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_user_and_toggle_active(): void
    {
        $admin = User::factory()->admin()->create();

        // Create Lecturer with profile
        $this->actingAs($admin)
            ->post('/admin/pengguna', [
                'nama' => 'Dosen Baru',
                'nim_nip' => '199101012020121001',
                'email' => 'dosen.baru@temudosen.test',
                'no_wa' => '081234567890',
                'role' => User::ROLE_LECTURER,
                'password' => 'password123',
                'is_active' => '1',
                'nidn' => '0001019101',
                'bidang_keahlian' => 'Sistem Cerdas',
                'ruang_kerja' => 'R.210',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $lecturer = User::where('email', 'dosen.baru@temudosen.test')->firstOrFail();
        $this->assertSame('Sistem Cerdas', $lecturer->lecturerProfile->bidang_keahlian);

        // Toggle inactive
        $this->actingAs($admin)
            ->patch("/admin/pengguna/{$lecturer->id}/toggle-aktif")
            ->assertSessionHas('success');
        $this->assertFalse($lecturer->fresh()->is_active);

        // Delete (no history)
        $this->actingAs($admin)
            ->delete("/admin/pengguna/{$lecturer->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $lecturer->id]);
    }

    public function test_admin_cannot_delete_user_with_history(): void
    {
        $admin = User::factory()->admin()->create();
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
            'topik' => 'Riwayat',
            'status' => Appointment::STATUS_WAITING,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/pengguna/{$student->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_admin_can_view_dashboard_schedules_and_logs_while_non_admins_get_403(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
        $this->actingAs($admin)->get('/admin/jadwal')->assertOk();
        $this->actingAs($admin)->get('/admin/log')->assertOk();

        $this->actingAs($student)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($student)->get('/admin/jadwal')->assertForbidden();
        $this->actingAs($student)->get('/admin/log')->assertForbidden();
    }
}
