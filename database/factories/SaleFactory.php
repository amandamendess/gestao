<?php

namespace Database\Factories;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $userId = User::query()->inRandomOrder()->value('usu_cod');
        $customerId = Customer::query()->where('status', true)->inRandomOrder()->value('id');

        return [
            'number' => 'VEN-' . now()->year . '-' . str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'customer_id' => $customerId ?? Customer::factory()->create(['status' => true])->id,
            'status' => SaleStatus::Draft->value,
            'sale_date' => now()->toDateString(),
            'subtotal' => '100.00',
            'discount' => '0.00',
            'surcharge' => '0.00',
            'total' => '100.00',
            'amount_paid' => '0.00',
            'notes' => fake()->boolean(40) ? fake()->sentence() : null,
            'confirmed_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'created_by' => $userId,
            'updated_by' => $userId,
            'cancelled_by' => null,
        ];
    }
}
