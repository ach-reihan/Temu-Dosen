<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_service_tenant_registration_creates_tenant_and_first_admin(): void
    {
        $this->get('/daftar-institusi')
            ->assertOk()
            ->assertSee('Daftarkan Institusi / Program Studi');

        $response = $this->post('/daftar-institusi', [
            'kode' => 'SI-ULM',
            'nama_tenant' => 'S1 Sistem Informasi',
            'fakultas_institusi' => 'Fakultas Teknik, Universitas Lambung Mangkurat',
            'admin_nama' => 'Admin Sistem Informasi',
            'admin_nim_nip' => 'ADM-SI01',
            'admin_email' => 'admin.si@temudosen.test',
            'admin_no_wa' => '081234567899',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $tenant = Tenant::where('kode', 'SI-ULM')->firstOrFail();
        $this->assertSame('S1 Sistem Informasi', $tenant->nama);
        $this->assertSame('si-ulm', $tenant->slug);
        $this->assertTrue($tenant->is_active);

        $admin = User::where('email', 'admin.si@temudosen.test')->firstOrFail();
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertAuthenticatedAs($admin);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('S1 Sistem Informasi')
            ->assertSee('SI-ULM');
    }

    public function test_tenant_registration_validates_duplicate_code_and_missing_fields(): void
    {
        Tenant::factory()->create(['kode' => 'TI-ULM', 'slug' => 'ti-ulm']);

        $this->from('/daftar-institusi')
            ->post('/daftar-institusi', [
                'kode' => 'TI-ULM',
                'nama_tenant' => '',
                'admin_nama' => '',
                'admin_nim_nip' => '',
                'admin_email' => 'invalid-email',
                'password' => '123',
                'password_confirmation' => '456',
            ])
            ->assertRedirect('/daftar-institusi')
            ->assertSessionHasErrors([
                'kode',
                'nama_tenant',
                'admin_nama',
                'admin_nim_nip',
                'admin_email',
                'password',
            ]);

        $this->assertGuest();
    }

    public function test_student_cannot_view_or_book_schedule_from_another_tenant(): void
    {
        $tenantA = Tenant::factory()->create(['kode' => 'PRODI-A', 'nama' => 'Prodi A']);
        $tenantB = Tenant::factory()->create(['kode' => 'PRODI-B', 'nama' => 'Prodi B']);

        $lecturerA = User::factory()->forTenant($tenantA)->lecturer()->create(['nama' => 'Dosen Prodi A']);
        $studentA = User::factory()->forTenant($tenantA)->student()->create();

        $lecturerB = User::factory()->forTenant($tenantB)->lecturer()->create(['nama' => 'Dosen Prodi B']);
        $scheduleB = Schedule::create([
            'lecturer_id' => $lecturerB->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'Ruang B',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        // Lecturer directory only lists same-tenant lecturers
        $this->actingAs($studentA)
            ->get('/mahasiswa/dosen')
            ->assertOk()
            ->assertSee($lecturerA->nama)
            ->assertDontSee($lecturerB->nama);

        // Accessing reservation form or booking cross-tenant schedule is forbidden (403)
        $this->actingAs($studentA)
            ->get(route('student.reservations.create', $scheduleB))
            ->assertForbidden();

        $this->actingAs($studentA)
            ->post(route('student.reservations.store', $scheduleB), [
                'topik' => 'Percobaan lintas tenant',
                'deskripsi' => 'Harus ditolak oleh server.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_can_only_manage_users_schedules_and_logs_within_own_tenant(): void
    {
        $tenantA = Tenant::factory()->create(['kode' => 'PRODI-A', 'nama' => 'Prodi A']);
        $tenantB = Tenant::factory()->create(['kode' => 'PRODI-B', 'nama' => 'Prodi B']);

        $adminA = User::factory()->forTenant($tenantA)->admin()->create();
        $lecturerA = User::factory()->forTenant($tenantA)->lecturer()->create(['nama' => 'Dosen Internal A']);

        $lecturerB = User::factory()->forTenant($tenantB)->lecturer()->create(['nama' => 'Dosen Eksternal B']);
        $studentB = User::factory()->forTenant($tenantB)->student()->create(['nama' => 'Mahasiswa Eksternal B']);

        $scheduleB = Schedule::create([
            'lecturer_id' => $lecturerB->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'lokasi' => 'Ruang Rahasia B',
            'durasi_menit' => 20,
            'kuota' => 3,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $appointmentB = Appointment::create([
            'schedule_id' => $scheduleB->id,
            'student_id' => $studentB->id,
            'no_antrean' => 1,
            'topik' => 'Topik Rahasia Tenant B',
            'status' => Appointment::STATUS_WAITING,
        ]);

        AppointmentLog::create([
            'appointment_id' => $appointmentB->id,
            'status_lama' => null,
            'status_baru' => Appointment::STATUS_WAITING,
            'changed_by' => $studentB->id,
        ]);

        // Lists only show own tenant data
        $this->actingAs($adminA)
            ->get('/admin/pengguna')
            ->assertOk()
            ->assertSee($lecturerA->nama)
            ->assertDontSee($lecturerB->nama);

        $this->actingAs($adminA)
            ->get('/admin/jadwal')
            ->assertOk()
            ->assertDontSee('Ruang Rahasia B');

        $this->actingAs($adminA)
            ->get('/admin/log')
            ->assertOk()
            ->assertDontSee($studentB->nama);

        // Cross-tenant user mutations return 403
        $this->actingAs($adminA)
            ->get(route('admin.users.edit', $lecturerB))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->put(route('admin.users.update', $lecturerB), [
                'nama' => 'Diubah Paksa',
                'nim_nip' => $lecturerB->nim_nip,
                'email' => $lecturerB->email,
                'role' => User::ROLE_LECTURER,
            ])
            ->assertForbidden();

        $this->actingAs($adminA)
            ->patch(route('admin.users.toggle-active', $lecturerB))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->delete(route('admin.users.destroy', $studentB))
            ->assertForbidden();
    }

    public function test_admin_can_update_own_tenant_profile_and_escapes_xss(): void
    {
        $tenant = Tenant::factory()->create([
            'kode' => 'TI-ULM',
            'nama' => 'S1 Teknologi Informasi',
            'fakultas_institusi' => 'Fakultas Teknik',
        ]);
        $admin = User::factory()->forTenant($tenant)->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.tenant.edit'))
            ->assertOk()
            ->assertSee('Profil Institusi / Program Studi')
            ->assertSee('TI-ULM');

        $this->actingAs($admin)
            ->put(route('admin.tenant.update'), [
                'nama' => '<script>alert(1)</script> Prodi TI',
                'fakultas_institusi' => 'FT ULM Banjarmasin',
            ])
            ->assertRedirect(route('admin.tenant.edit'))
            ->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('<script>alert(1)</script> Prodi TI', $tenant->nama);
        $this->assertSame('FT ULM Banjarmasin', $tenant->fakultas_institusi);

        $this->actingAs($admin)
            ->get(route('admin.tenant.edit'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_inactive_tenant_blocks_login_and_logs_out_existing_session(): void
    {
        $inactiveTenant = Tenant::factory()->inactive()->create();
        $user = User::factory()->forTenant($inactiveTenant)->student()->create([
            'email' => 'tenant.nonaktif@temudosen.test',
            'password_hash' => Hash::make('password123'),
        ]);

        // Cannot login when tenant is inactive
        $this->from('/login')
            ->post('/login', [
                'identifier' => 'tenant.nonaktif@temudosen.test',
                'password' => 'password123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Program studi / institusi Anda sedang nonaktif. Hubungi administrator.',
            ]);

        $this->assertGuest();

        // Already-authenticated session gets terminated by EnsureTenantIsActive middleware
        $this->actingAs($user)
            ->get('/mahasiswa/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'identifier' => 'Program studi / institusi Anda sedang nonaktif. Hubungi administrator.',
            ]);

        $this->assertGuest();
    }
}
