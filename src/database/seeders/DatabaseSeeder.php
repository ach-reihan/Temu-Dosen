<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\LecturerProfile;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with realistic Indonesian multi-tenant demo data.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // Tenant 1: S1 Teknologi Informasi (ULM)
        $tenantTi = Tenant::create([
            'kode' => 'TI-ULM',
            'nama' => 'S1 Teknologi Informasi',
            'slug' => 'ti-ulm',
            'fakultas_institusi' => 'Fakultas Teknik, Universitas Lambung Mangkurat',
            'is_active' => true,
        ]);

        // Tenant 2: S1 Teknik Elektro (ULM) — demonstrates multi-tenant SaaS isolation
        $tenantTe = Tenant::create([
            'kode' => 'TE-ULM',
            'nama' => 'S1 Teknik Elektro',
            'slug' => 'te-ulm',
            'fakultas_institusi' => 'Fakultas Teknik, Universitas Lambung Mangkurat',
            'is_active' => true,
        ]);

        // --- Tenant 1 (TI-ULM) Users ---
        // 1 Admin
        User::create([
            'tenant_id' => $tenantTi->id,
            'nama' => 'Administrator TemuDosen',
            'nim_nip' => 'ADM001',
            'email' => 'admin@temudosen.test',
            'no_wa' => '081200000001',
            'password_hash' => $defaultPassword,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // 3 Lecturers + Lecturer Profiles
        $lecturerData = [
            [
                'nama' => 'Dr. Budi Santoso, S.Kom., M.T.',
                'nim_nip' => '197905122005011002',
                'email' => 'dosen1@temudosen.test',
                'no_wa' => '081251000101',
                'nidn' => '0012057901',
                'bidang_keahlian' => 'Rekayasa Perangkat Lunak & Arsitektur Sistem',
                'ruang_kerja' => 'Ruang Dosen TI Lt. 2 - R.204',
            ],
            [
                'nama' => 'Siti Rahmawati, S.T., M.Kom.',
                'nim_nip' => '198608242012122001',
                'email' => 'dosen2@temudosen.test',
                'no_wa' => '081251000102',
                'nidn' => '0024088602',
                'bidang_keahlian' => 'Basis Data, Data Mining & Sistem Informasi',
                'ruang_kerja' => 'Ruang Dosen TI Lt. 2 - R.207',
            ],
            [
                'nama' => 'Hendra Wijaya, S.Kom., M.Cs.',
                'nim_nip' => '199003152019031005',
                'email' => 'dosen3@temudosen.test',
                'no_wa' => '081251000103',
                'nidn' => '0015039003',
                'bidang_keahlian' => 'Jaringan Komputer & Keamanan Siber',
                'ruang_kerja' => 'Ruang Lab Jaringan Lt. 3 - R.302',
            ],
        ];

        $lecturers = [];
        foreach ($lecturerData as $item) {
            $lecturer = User::create([
                'tenant_id' => $tenantTi->id,
                'nama' => $item['nama'],
                'nim_nip' => $item['nim_nip'],
                'email' => $item['email'],
                'no_wa' => $item['no_wa'],
                'password_hash' => $defaultPassword,
                'role' => User::ROLE_LECTURER,
                'is_active' => true,
            ]);

            LecturerProfile::create([
                'user_id' => $lecturer->id,
                'nidn' => $item['nidn'],
                'bidang_keahlian' => $item['bidang_keahlian'],
                'ruang_kerja' => $item['ruang_kerja'],
            ]);

            $lecturers[] = $lecturer;
        }

        // 5 Students
        $studentData = [
            ['nama' => 'Ahmad Fauzan', 'nim_nip' => '2310817110001', 'email' => 'mhs1@temudosen.test', 'no_wa' => '082151001001'],
            ['nama' => 'Nadia Putri Lestari', 'nim_nip' => '2310817220002', 'email' => 'mhs2@temudosen.test', 'no_wa' => '082151001002'],
            ['nama' => 'Rizky Pratama', 'nim_nip' => '2310817110003', 'email' => 'mhs3@temudosen.test', 'no_wa' => '082151001003'],
            ['nama' => 'Dina Maharani', 'nim_nip' => '2310817220004', 'email' => 'mhs4@temudosen.test', 'no_wa' => '082151001004'],
            ['nama' => 'Bagus Setiawan', 'nim_nip' => '2310817110005', 'email' => 'mhs5@temudosen.test', 'no_wa' => '082151001005'],
        ];

        $students = [];
        foreach ($studentData as $item) {
            $students[] = User::create([
                'tenant_id' => $tenantTi->id,
                'nama' => $item['nama'],
                'nim_nip' => $item['nim_nip'],
                'email' => $item['email'],
                'no_wa' => $item['no_wa'],
                'password_hash' => $defaultPassword,
                'role' => User::ROLE_STUDENT,
                'is_active' => true,
            ]);
        }

        // Sample Schedules for Tenant 1 (all satisfy CHECK constraints)
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $nextWeek = now()->addDays(3)->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $schedule1 = Schedule::create([
            'lecturer_id' => $lecturers[0]->id,
            'tanggal' => $today,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'Ruang Dosen TI Lt. 2 - R.204',
            'durasi_menit' => 15,
            'kuota' => 6,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $schedule2 = Schedule::create([
            'lecturer_id' => $lecturers[1]->id,
            'tanggal' => $tomorrow,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'lokasi' => 'Ruang Dosen TI Lt. 2 - R.207',
            'durasi_menit' => 20,
            'kuota' => 5,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $schedule3 = Schedule::create([
            'lecturer_id' => $lecturers[2]->id,
            'tanggal' => $nextWeek,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:30:00',
            'lokasi' => 'Ruang Lab Jaringan Lt. 3 - R.302',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $scheduleClosed = Schedule::create([
            'lecturer_id' => $lecturers[0]->id,
            'tanggal' => $yesterday,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'lokasi' => 'Ruang Dosen TI Lt. 2 - R.204',
            'durasi_menit' => 15,
            'kuota' => 4,
            'status' => Schedule::STATUS_CLOSED,
        ]);

        // Sample Appointments & Audit Logs for Tenant 1
        $this->seedAppointment(
            schedule: $scheduleClosed,
            student: $students[0],
            queueNumber: 1,
            topic: 'Review Bab I & Rumusan Masalah Skripsi',
            description: 'Konsultasi perbaikan latar belakang dan batasan masalah pada proposal tugas akhir.',
            finalStatus: Appointment::STATUS_COMPLETED,
            lecturerNote: 'Perjelas rumusan masalah poin 2 dan tambahkan referensi jurnal 5 tahun terakhir.',
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[0]->id],
                [Appointment::STATUS_WAITING, Appointment::STATUS_APPROVED, $lecturers[0]->id],
                [Appointment::STATUS_APPROVED, Appointment::STATUS_IN_PROGRESS, $lecturers[0]->id],
                [Appointment::STATUS_IN_PROGRESS, Appointment::STATUS_COMPLETED, $lecturers[0]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule1,
            student: $students[0],
            queueNumber: 1,
            topic: 'Bimbingan Perancangan ERD TemuDosen',
            description: 'Validasi relasi tabel appointments dan appointment_logs beserta aturan ON DELETE.',
            finalStatus: Appointment::STATUS_IN_PROGRESS,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[0]->id],
                [Appointment::STATUS_WAITING, Appointment::STATUS_APPROVED, $lecturers[0]->id],
                [Appointment::STATUS_APPROVED, Appointment::STATUS_IN_PROGRESS, $lecturers[0]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule1,
            student: $students[1],
            queueNumber: 2,
            topic: 'Diskusi Use Case & Activity Diagram',
            description: 'Pengecekan alur bisnis pemesanan slot dan pembatalan antrean mahasiswa.',
            finalStatus: Appointment::STATUS_APPROVED,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[1]->id],
                [Appointment::STATUS_WAITING, Appointment::STATUS_APPROVED, $lecturers[0]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule1,
            student: $students[2],
            queueNumber: 3,
            topic: 'Konsultasi Judul Kerja Praktik',
            description: 'Mengajukan dua alternatif judul kerja praktik di instansi pemerintahan.',
            finalStatus: Appointment::STATUS_WAITING,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[2]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule2,
            student: $students[3],
            queueNumber: 1,
            topic: 'Normalisasi Skema Basis Data',
            description: 'Verifikasi bentuk normal ketiga (3NF) pada rancangan sistem inventaris.',
            finalStatus: Appointment::STATUS_APPROVED,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[3]->id],
                [Appointment::STATUS_WAITING, Appointment::STATUS_APPROVED, $lecturers[1]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule2,
            student: $students[4],
            queueNumber: 2,
            topic: 'Permintaan Tanda Tangan KRS',
            description: 'Mohon tanda tangan perubahan mata kuliah pilihan semester ini.',
            finalStatus: Appointment::STATUS_REJECTED,
            lecturerNote: 'Slot ini khusus bimbingan basis data dan tugas akhir. Silakan hubungi akademik untuk urusan KRS.',
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[4]->id],
                [Appointment::STATUS_WAITING, Appointment::STATUS_REJECTED, $lecturers[1]->id],
            ],
        );

        $this->seedAppointment(
            schedule: $schedule3,
            student: $students[1],
            queueNumber: 1,
            topic: 'Konfigurasi Cloudflare Tunnel & Firewall',
            description: 'Review arsitektur jaringan Docker bridge dan isolasi database internal.',
            finalStatus: Appointment::STATUS_WAITING,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $students[1]->id],
            ],
        );

        // --- Tenant 2 (TE-ULM) Demo Data ---
        User::create([
            'tenant_id' => $tenantTe->id,
            'nama' => 'Administrator Teknik Elektro',
            'nim_nip' => 'ADM-TE01',
            'email' => 'admin.te@temudosen.test',
            'no_wa' => '081200000002',
            'password_hash' => $defaultPassword,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $teLecturer = User::create([
            'tenant_id' => $tenantTe->id,
            'nama' => 'Dr. Ir. Rahmat Hidayat, S.T., M.T.',
            'nim_nip' => '198104182008011004',
            'email' => 'dosen.te1@temudosen.test',
            'no_wa' => '081251000201',
            'password_hash' => $defaultPassword,
            'role' => User::ROLE_LECTURER,
            'is_active' => true,
        ]);

        LecturerProfile::create([
            'user_id' => $teLecturer->id,
            'nidn' => '0018048104',
            'bidang_keahlian' => 'Sistem Tenaga & Kendali Otomatis',
            'ruang_kerja' => 'Ruang Dosen TE Lt. 1 - R.105',
        ]);

        $teStudent = User::create([
            'tenant_id' => $tenantTe->id,
            'nama' => 'Fajar Nugroho',
            'nim_nip' => '2310815110001',
            'email' => 'mhs.te1@temudosen.test',
            'no_wa' => '082151002001',
            'password_hash' => $defaultPassword,
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ]);

        $teSchedule = Schedule::create([
            'lecturer_id' => $teLecturer->id,
            'tanggal' => $tomorrow,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'Ruang Dosen TE Lt. 1 - R.105',
            'durasi_menit' => 20,
            'kuota' => 4,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $this->seedAppointment(
            schedule: $teSchedule,
            student: $teStudent,
            queueNumber: 1,
            topic: 'Bimbingan Perancangan Kendali PID Motor DC',
            description: 'Evaluasi hasil simulasi respons transien pada MATLAB/Simulink.',
            finalStatus: Appointment::STATUS_WAITING,
            lecturerNote: null,
            transitions: [
                [null, Appointment::STATUS_WAITING, $teStudent->id],
            ],
        );
    }

    /**
     * @param  array<int, array{0: string|null, 1: string, 2: int}>  $transitions
     */
    private function seedAppointment(
        Schedule $schedule,
        User $student,
        int $queueNumber,
        string $topic,
        string $description,
        string $finalStatus,
        ?string $lecturerNote,
        array $transitions,
    ): Appointment {
        $appointment = Appointment::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'no_antrean' => $queueNumber,
            'topik' => $topic,
            'deskripsi' => $description,
            'status' => $finalStatus,
            'catatan_dosen' => $lecturerNote,
        ]);

        foreach ($transitions as [$oldStatus, $newStatus, $changedBy]) {
            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'status_lama' => $oldStatus,
                'status_baru' => $newStatus,
                'changed_by' => $changedBy,
            ]);
        }

        return $appointment;
    }
}
