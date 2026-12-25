<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_indonesian_error_views_render_cleanly(): void
    {
        $this->view('errors.403')
            ->assertSee('403')
            ->assertSee('Akses Ditolak');

        $this->view('errors.404')
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan');

        $this->view('errors.429')
            ->assertSee('429')
            ->assertSee('Terlalu Banyak Permintaan');

        $this->view('errors.500')
            ->assertSee('500')
            ->assertSee('Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.');

        $this->view('errors.503')
            ->assertSee('503')
            ->assertSee('Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.');
    }

    public function test_unknown_route_returns_custom_indonesian_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_forbidden_route_returns_custom_indonesian_403_page(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }
}
