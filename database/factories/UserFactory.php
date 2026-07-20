<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'usu_name' => fake()->name(),
            'usu_cpf' => str_pad((string) fake()->numberBetween(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'usu_email' => fake()->unique()->safeEmail(),
            'usu_password' => static::$password ??= 'password',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this;
    }
}
