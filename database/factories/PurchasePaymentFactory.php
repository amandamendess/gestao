<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchasePayment>
 */
class PurchasePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purchase = Purchase::query()->inRandomOrder()->first() ?? Purchase::factory()->create();
        $status = fake()->randomElement([
            PurchasePayment::STATUS_PENDING,
            PurchasePayment::STATUS_PAID,
        ]);
        $amount = number_format(fake()->randomFloat(2, 1, 150), 2, '.', '');

        return [
            'purchase_id' => $purchase->id,
            'payment_method' => fake()->randomElement(PurchasePayment::PAYMENT_METHODS),
            'amount' => $amount,
            'due_date' => now()->addDays(fake()->numberBetween(0, 60))->toDateString(),
            'paid_at' => $status === PurchasePayment::STATUS_PAID ? now() : null,
            'status' => $status,
            'installment_number' => fake()->boolean(40) ? fake()->numberBetween(1, 6) : null,
            'notes' => fake()->boolean(35) ? fake()->sentence() : null,
            'created_by' => User::query()->inRandomOrder()->value('usu_cod'),
        ];
    }
}
