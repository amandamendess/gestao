<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isCompany = fake()->boolean();
        $type = $isCompany ? 'company' : 'individual';

        return [
            'type' => $type,
            'name' => $isCompany ? fake()->company() : fake()->name(),
            'trade_name' => $isCompany ? fake()->companySuffix() . ' ' . fake()->word() : null,
            'document' => $isCompany ? self::generateCnpj() : self::generateCpf(),
            'state_registration' => $isCompany ? (string) fake()->numberBetween(10000000, 99999999) : null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => preg_replace('/\D+/', '', fake()->numerify('(##) ####-####')),
            'mobile' => preg_replace('/\D+/', '', fake()->numerify('(##) 9####-####')),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => preg_replace('/\D+/', '', fake()->numerify('(##) 9####-####')),
            'zip_code' => preg_replace('/\D+/', '', fake()->numerify('#####-###')),
            'street' => fake()->streetName(),
            'number' => (string) fake()->numberBetween(1, 9999),
            'complement' => fake()->boolean(30) ? fake()->secondaryAddress() : null,
            'neighborhood' => fake()->citySuffix(),
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'payment_terms' => fake()->randomElement(['A vista', '15 dias', '30 dias', '45 dias']),
            'notes' => fake()->boolean(25) ? fake()->sentence() : null,
            'status' => fake()->boolean(80),
            'created_by' => User::query()->inRandomOrder()->value('usu_cod'),
            'updated_by' => User::query()->inRandomOrder()->value('usu_cod'),
        ];
    }

    public function individual(): static
    {
        return $this->state(fn () => [
            'type' => 'individual',
            'trade_name' => null,
            'state_registration' => null,
            'document' => self::generateCpf(),
        ]);
    }

    public function company(): static
    {
        return $this->state(fn () => [
            'type' => 'company',
            'trade_name' => fake()->company(),
            'state_registration' => (string) fake()->numberBetween(10000000, 99999999),
            'document' => self::generateCnpj(),
        ]);
    }

    private static function generateCpf(): string
    {
        $numbers = [];

        for ($i = 0; $i < 9; $i++) {
            $numbers[] = random_int(0, 9);
        }

        $numbers[] = self::cpfDigit($numbers, 10);
        $numbers[] = self::cpfDigit($numbers, 11);

        return implode('', $numbers);
    }

    private static function cpfDigit(array $numbers, int $factor): int
    {
        $sum = 0;

        foreach ($numbers as $number) {
            $sum += $number * $factor;
            $factor--;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }

    private static function generateCnpj(): string
    {
        $numbers = [];

        for ($i = 0; $i < 12; $i++) {
            $numbers[] = random_int(0, 9);
        }

        $first = self::cnpjDigit($numbers, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $numbers[] = $first;
        $second = self::cnpjDigit($numbers, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $numbers[] = $second;

        return implode('', $numbers);
    }

    private static function cnpjDigit(array $numbers, array $weights): int
    {
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += $numbers[$index] * $weight;
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
