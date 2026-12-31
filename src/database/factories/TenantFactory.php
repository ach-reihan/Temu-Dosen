<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('PRODI-???'));
        $name = 'Program Studi '.fake()->unique()->words(2, true);

        return [
            'kode' => $code,
            'nama' => $name,
            'slug' => Str::slug($code),
            'fakultas_institusi' => 'Universitas Lambung Mangkurat',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
