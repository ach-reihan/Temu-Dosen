<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => fn () => Tenant::query()->orderBy('id')->value('id') ?? Tenant::factory()->create()->id,
            'nama' => fake()->name(),
            'nim_nip' => fake()->unique()->numerify('2310817######'),
            'email' => fake()->unique()->safeEmail(),
            'no_wa' => '08'.fake()->numerify('##########'),
            'password_hash' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim_nip' => 'ADM'.fake()->unique()->numerify('###'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function lecturer(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim_nip' => fake()->unique()->numerify('1985########00#'),
            'role' => User::ROLE_LECTURER,
        ]);
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_STUDENT,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $tenant->id,
        ]);
    }
}
