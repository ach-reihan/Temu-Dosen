<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\LecturerProfile;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('tenants', [
            'id', 'kode', 'nama', 'slug', 'fakultas_institusi', 'is_active', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('tenants', 'updated_at'));

        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'tenant_id', 'nama', 'nim_nip', 'email', 'no_wa', 'password_hash', 'role', 'is_active', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('users', 'updated_at'));

        $this->assertTrue(Schema::hasColumns('lecturer_profiles', [
            'id', 'user_id', 'nidn', 'bidang_keahlian', 'ruang_kerja',
        ]));

        $this->assertTrue(Schema::hasColumns('schedules', [
            'id', 'lecturer_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'lokasi', 'durasi_menit', 'kuota', 'status', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('schedules', 'updated_at'));

        $this->assertTrue(Schema::hasColumns('appointments', [
            'id', 'schedule_id', 'student_id', 'no_antrean', 'topik', 'deskripsi', 'status', 'catatan_dosen', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('appointment_logs', [
            'id', 'appointment_id', 'status_lama', 'status_baru', 'changed_by', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('appointment_logs', 'updated_at'));
    }

    public function test_user_model_uses_password_hash_for_authentication(): void
    {
        $user = User::factory()->create([
            'password_hash' => 'secret123',
        ]);

        $this->assertSame('password_hash', $user->getAuthPasswordName());
        $this->assertSame($user->password_hash, $user->getAuthPassword());
        $this->assertSame('', $user->getRememberTokenName());
        $this->assertTrue(Hash::check('secret123', $user->getAuthPassword()));
    }

    public function test_database_seeder_populates_demo_data_and_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Tenant::count());
        $this->assertSame(2, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(4, User::where('role', User::ROLE_LECTURER)->count());
        $this->assertSame(6, User::where('role', User::ROLE_STUDENT)->count());
        $this->assertSame(4, LecturerProfile::count());
        $this->assertSame(5, Schedule::count());
        $this->assertSame(8, Appointment::count());
        $this->assertGreaterThanOrEqual(8, AppointmentLog::count());

        $lecturer = User::where('email', 'dosen1@temudosen.test')->firstOrFail();
        $this->assertTrue($lecturer->isLecturer());
        $this->assertSame('TI-ULM', $lecturer->tenant->kode);
        $this->assertNotNull($lecturer->lecturerProfile);
        $this->assertNotEmpty($lecturer->schedules);

        $teLecturer = User::where('email', 'dosen.te1@temudosen.test')->firstOrFail();
        $this->assertSame('TE-ULM', $teLecturer->tenant->kode);

        $appointment = Appointment::with(['schedule', 'student', 'logs'])->firstOrFail();
        $this->assertNotNull($appointment->schedule);
        $this->assertNotNull($appointment->student);
        $this->assertNotEmpty($appointment->logs);
    }

    public function test_deleting_tenant_with_users_is_restricted(): void
    {
        $tenant = Tenant::factory()->create();
        User::factory()->forTenant($tenant)->student()->create();

        $this->expectException(QueryException::class);

        $tenant->delete();
    }

    public function test_duplicate_queue_number_in_same_schedule_is_rejected(): void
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

        Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $studentA->id,
            'no_antrean' => 1,
            'topik' => 'Bimbingan 1',
            'status' => Appointment::STATUS_WAITING,
        ]);

        $this->expectException(QueryException::class);

        Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $studentB->id,
            'no_antrean' => 1,
            'topik' => 'Bimbingan Duplikat',
            'status' => Appointment::STATUS_WAITING,
        ]);
    }

    public function test_deleting_appointment_cascades_to_appointment_logs(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create();

        $schedule = Schedule::create([
            'lecturer_id' => $lecturer->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 2,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $appointment = Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'no_antrean' => 1,
            'topik' => 'Uji Cascade',
            'status' => Appointment::STATUS_WAITING,
        ]);

        AppointmentLog::create([
            'appointment_id' => $appointment->id,
            'status_lama' => null,
            'status_baru' => Appointment::STATUS_WAITING,
            'changed_by' => $student->id,
        ]);

        $this->assertDatabaseCount('appointment_logs', 1);

        $appointment->delete();

        $this->assertDatabaseCount('appointment_logs', 0);
    }

    public function test_deleting_schedule_with_appointments_is_restricted(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create();

        $schedule = Schedule::create([
            'lecturer_id' => $lecturer->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 2,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'no_antrean' => 1,
            'topik' => 'Uji Restrict',
            'status' => Appointment::STATUS_WAITING,
        ]);

        $this->expectException(QueryException::class);

        $schedule->delete();
    }
}
