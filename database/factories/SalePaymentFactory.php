<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SalePayment>
 */
class SalePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sale = Sale::query()->inRandomOrder()->first() ?? Sale::factory()->create();
        $status = fake()->randomElement([
            SalePayment::STATUS_PENDING,
            SalePayment::STATUS_PAID,
        ]);

        $amount = number_format(fake()->randomFloat(2, 1, 200), 2, '.', '');

        return [
            'sale_id' => $sale->id,
            'payment_method' => fake()->randomElement(SalePayment::PAYMENT_METHODS),
            'amount' => $amount,
            'due_date' => now()->addDays(fake()->numberBetween(0, 90))->toDateString(),
            'paid_at' => $status === SalePayment::STATUS_PAID ? now() : null,
            'status' => $status,
            'installment_number' => fake()->boolean(40) ? fake()->numberBetween(1, 6) : null,
            'notes' => fake()->boolean(35) ? fake()->sentence() : null,
            'created_by' => User::query()->inRandomOrder()->value('usu_cod'),
        ];
    }
}
