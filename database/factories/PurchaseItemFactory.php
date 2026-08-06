<?php

namespace Database\Factories;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purchase = Purchase::query()->inRandomOrder()->first() ?? Purchase::factory()->create();
        $product = Product::query()->where('status', true)->whereNull('deleted_at')->inRandomOrder()->first() ?? Product::factory()->create();
        $unit = MeasurementUnit::query()->find($product->measurement_unit_id);
        $allowsDecimal = (bool) ($unit?->allows_decimal ?? false);

        $quantity = $allowsDecimal
            ? number_format(fake()->randomFloat(3, 1, 20), 3, '.', '')
            : number_format((float) fake()->numberBetween(1, 20), 3, '.', '');

        $unitCost = number_format(fake()->randomFloat(2, 1, 200), 2, '.', '');
        $subtotal = number_format((float) $quantity * (float) $unitCost, 2, '.', '');
        $discount = number_format(fake()->randomFloat(2, 0, (float) $subtotal), 2, '.', '');
        $total = number_format((float) $subtotal - (float) $discount, 2, '.', '');

        return [
            'purchase_id' => $purchase->id,
            'product_id' => $product->getKey(),
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'measurement_unit' => $unit?->abbreviation,
            'quantity' => $quantity,
            'received_quantity' => '0.000',
            'unit_cost' => $unitCost,
            'discount' => $discount,
            'subtotal' => $subtotal,
            'total' => $total,
        ];
    }
}
