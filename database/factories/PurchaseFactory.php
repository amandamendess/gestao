<?php

namespace Database\Factories;

use App\Enums\PurchasePaymentStatus;
use App\Enums\PurchaseStatus;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $userId = User::query()->inRandomOrder()->value('usu_cod');
        $supplierId = Supplier::query()->where('status', true)->whereNull('deleted_at')->inRandomOrder()->value('id');

        return [
            'number' => 'COM-' . now()->year . '-' . str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'supplier_id' => $supplierId ?? Supplier::factory()->create(['status' => true])->id,
            'status' => PurchaseStatus::Draft->value,
            'payment_status' => PurchasePaymentStatus::Pending->value,
            'purchase_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(fake()->numberBetween(1, 20))->toDateString(),
            'received_at' => null,
            'subtotal' => '100.00',
            'discount' => '0.00',
            'surcharge' => '0.00',
            'freight' => '0.00',
            'total' => '100.00',
            'amount_paid' => '0.00',
            'notes' => fake()->boolean(35) ? fake()->sentence() : null,
            'confirmed_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'created_by' => $userId,
            'updated_by' => $userId,
            'received_by' => null,
            'cancelled_by' => null,
        ];
    }
}
