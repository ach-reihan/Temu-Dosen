<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_in_indonesian(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke TemuDosen')
            ->assertSee('Email atau NIM/NIP');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Pendaftaran Akun Mahasiswa');
    }

    public function test_all_three_roles_can_login_and_are_redirected_to_their_dashboards(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@temudosen.test',
            'nim_nip' => 'ADM001',
            'password_hash' => Hash::make('password123'),
        ]);
        $lecturer = User::factory()->lecturer()->create([
            'email' => 'dosen1@temudosen.test',
            'nim_nip' => '197905122005011002',
            'password_hash' => Hash::make('password123'),
        ]);
        $student = User::factory()->student()->create([
            'email' => 'mhs1@temudosen.test',
            'nim_nip' => '2310817110001',
            'password_hash' => Hash::make('password123'),
        ]);

        // Admin by email
        $this->post('/login', [
            'identifier' => 'admin@temudosen.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Lecturer by NIP
        $this->post('/login', [
            'identifier' => '197905122005011002',
            'password' => 'password123',
        ])->assertRedirect(route('lecturer.dashboard'));
        $this->assertAuthenticatedAs($lecturer);
        $this->post('/logout')->assertRedirect(route('login'));

        // Student by NIM
        $this->post('/login', [
            'identifier' => '2310817110001',
            'password' => 'password123',
        ])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($student);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->student()->inactive()->create([
            'email' => 'nonaktif@temudosen.test',
            'password_hash' => Hash::make('password123'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'identifier' => 'nonaktif@temudosen.test',
                'password' => 'password123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_sql_injection_payload_in_login_fails_safely(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@temudosen.test',
            'password_hash' => Hash::make('password123'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'identifier' => "' OR '1'='1",
                'password' => "' OR '1'='1",
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identifier']);

        $this->assertGuest();
    }

    public function test_login_validation_returns_indonesian_errors(): void
    {
        $this->from('/login')
            ->post('/login', [
                'identifier' => '',
                'password' => '',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identifier' => 'Email atau NIM/NIP wajib diisi.',
                'password' => 'Kata sandi wajib diisi.',
            ]);
    }

    public function test_student_registration_forces_student_role_and_logs_in(): void
    {
        $tenant = Tenant::factory()->create([
            'kode' => 'TI-TEST',
            'nama' => 'S1 Teknologi Informasi',
        ]);

        $response = $this->post('/register', [
            'tenant_id' => $tenant->id,
            'nama' => 'Mahasiswa Baru',
            'nim_nip' => '2310817110099',
            'email' => 'baru@temudosen.test',
            'no_wa' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin', // attempted privilege escalation must be ignored
        ]);

        $response->assertRedirect(route('student.dashboard'));

        $user = User::where('email', 'baru@temudosen.test')->firstOrFail();
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password123', $user->password_hash));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_and_invalid_inputs(): void
    {
        $inactiveTenant = Tenant::factory()->inactive()->create();

        User::factory()->student()->create([
            'email' => 'existing@temudosen.test',
            'nim_nip' => '2310817110055',
        ]);

        $this->from('/register')
            ->post('/register', [
                'tenant_id' => $inactiveTenant->id,
                'nama' => '',
                'nim_nip' => '2310817110055',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['tenant_id', 'nama', 'nim_nip', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_routes(): void
    {
        $this->get('/mahasiswa/dashboard')->assertRedirect(route('login'));
        $this->get('/dosen/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_unauthorized_cross_role_access_returns_403(): void
    {
        $student = User::factory()->student()->create();
        $lecturer = User::factory()->lecturer()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($student)->get('/mahasiswa/dashboard')->assertOk();

        $this->actingAs($lecturer)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($lecturer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($lecturer)->get('/dosen/dashboard')->assertOk();

        $this->actingAs($admin)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_user_can_update_profile_and_escapes_xss_output(): void
    {
        $lecturer = User::factory()->lecturer()->create([
            'email' => 'dosen@temudosen.test',
        ]);

        $this->actingAs($lecturer)
            ->put('/profil', [
                'nama' => '<script>alert(1)</script> Budi',
                'email' => 'dosen.baru@temudosen.test',
                'no_wa' => '081299998888',
                'nidn' => '0012057999',
                'bidang_keahlian' => 'Keamanan Siber',
                'ruang_kerja' => 'R.301',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $lecturer->refresh()->load('lecturerProfile');
        $this->assertSame('dosen.baru@temudosen.test', $lecturer->email);
        $this->assertSame('0012057999', $lecturer->lecturerProfile->nidn);
        $this->assertSame('Keamanan Siber', $lecturer->lecturerProfile->bidang_keahlian);
        $this->assertSame('R.301', $lecturer->lecturerProfile->ruang_kerja);

        $this->actingAs($lecturer)
            ->get('/profil')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $student = User::factory()->student()->create([
            'password_hash' => Hash::make('oldpassword'),
        ]);

        // Wrong current password rejected
        $this->actingAs($student)
            ->from('/profil')
            ->put('/profil/sandi', [
                'current_password' => 'wrongpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors(['current_password']);

        // Valid change succeeds
        $this->actingAs($student)
            ->put('/profil/sandi', [
                'current_password' => 'oldpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue(Hash::check('newpassword123', $student->password_hash));
    }
}
