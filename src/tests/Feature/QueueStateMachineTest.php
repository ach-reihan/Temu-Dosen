<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AppointmentService::class);
    }

    public function test_quota_limit_and_no_queue_number_reuse_and_dynamic_estimation(): void
    {
        $lecturer = User::factory()->lecturer()->create();
        $s1 = User::factory()->student()->create();
        $s2 = User::factory()->student()->create();
        $s3 = User::factory()->student()->create();
        $s4 = User::factory()->student()->create();

        $schedule = Schedule::create([
            'lecturer_id' => $lecturer->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'lokasi' => 'R.204',
            'durasi_menit' => 15,
            'kuota' => 3,
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        $a1 = $this->service->bookSlot($schedule->id, $s1, 'Topik 1');
        $a2 = $this->service->bookSlot($schedule->id, $s2, 'Topik 2');
        $a3 = $this->service->bookSlot($schedule->id, $s3, 'Topik 3');

        $this->assertSame([1, 2, 3], [$a1->no_antrean, $a2->no_antrean, $a3->no_antrean]);
        $this->assertSame('09:30', $this->service->estimateTime($a3)['estimated_time']);

        // Quota full -> 4th student rejected
        try {
            $this->service->bookSlot($schedule->id, $s4, 'Topik 4');
            $this->fail('Expected BusinessRuleException when quota is full.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('penuh', $e->getMessage());
        }

        // Cancel #2 -> #3 moves up to 09:15 and #4 can book and gets #4 (not #2!)
        $this->service->transitionStatus($a2, Appointment::STATUS_CANCELLED, $s2);
        $this->assertSame(1, $this->service->estimateTime($a3)['active_ahead']);
        $this->assertSame('09:15', $this->service->estimateTime($a3)['estimated_time']);

        $a4 = $this->service->bookSlot($schedule->id, $s4, 'Topik 4');
        $this->assertSame(4, $a4->no_antrean);
        $this->assertSame(2, $this->service->estimateTime($a4)['active_ahead']);
        $this->assertSame('09:30', $this->service->estimateTime($a4)['estimated_time']);
    }

    public function test_full_valid_lifecycle_creates_audit_logs_and_rejects_invalid_transitions(): void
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

        $appointment = $this->service->bookSlot($schedule->id, $student, 'Review Bab 3');

        // Invalid jump: menunggu -> selesai
        try {
            $this->service->transitionStatus($appointment, Appointment::STATUS_COMPLETED, $lecturer, 'Catatan');
            $this->fail('Invalid transition menunggu -> selesai should be rejected.');
        } catch (BusinessRuleException) {
            $this->assertSame(Appointment::STATUS_WAITING, $appointment->fresh()->status);
        }

        // Approve -> Call Next (berlangsung) -> Complete (selesai)
        $this->actingAs($lecturer)
            ->patch("/dosen/antrean/{$appointment->id}/setujui")
            ->assertSessionHas('success');
        $this->actingAs($lecturer)
            ->post("/dosen/antrean/{$schedule->id}/panggil-berikutnya")
            ->assertSessionHas('success');
        $this->actingAs($lecturer)
            ->patch("/dosen/antrean/{$appointment->id}/selesai", [
                'catatan_dosen' => 'Perbaiki diagram alur pada Bab 3.',
            ])
            ->assertSessionHas('success');

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->status);
        $this->assertSame('Perbaiki diagram alur pada Bab 3.', $appointment->catatan_dosen);
        $this->assertDatabaseCount('appointment_logs', 4);

        // Terminal state cannot change again
        $this->expectException(BusinessRuleException::class);
        $this->service->transitionStatus($appointment, Appointment::STATUS_APPROVED, $lecturer);
    }

    public function test_rejection_requires_reason_and_saves_catatan_dosen(): void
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

        $appointment = $this->service->bookSlot($schedule->id, $student, 'Tanda tangan KRS');

        $this->actingAs($lecturer)
            ->from('/dosen/antrean')
            ->patch("/dosen/antrean/{$appointment->id}/tolak", ['catatan_dosen' => ''])
            ->assertSessionHasErrors(['catatan_dosen']);

        $this->actingAs($lecturer)
            ->patch("/dosen/antrean/{$appointment->id}/tolak", [
                'catatan_dosen' => 'Silakan ajukan melalui bagian akademik.',
            ])
            ->assertSessionHas('success');

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_REJECTED, $appointment->status);
        $this->assertSame('Silakan ajukan melalui bagian akademik.', $appointment->catatan_dosen);
    }
}
