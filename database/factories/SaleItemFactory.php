<?php

namespace Database\Factories;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SaleItem>
 */
class SaleItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sale = Sale::query()->inRandomOrder()->first() ?? Sale::factory()->create();
        $product = Product::query()->inRandomOrder()->first() ?? Product::factory()->create();
        $unit = MeasurementUnit::query()->find($product->measurement_unit_id);
        $allowsDecimal = (bool) ($unit?->allows_decimal ?? false);

        $quantity = $allowsDecimal
            ? number_format(fake()->randomFloat(3, 1, 10), 3, '.', '')
            : number_format((float) fake()->numberBetween(1, 10), 3, '.', '');

        $unitPrice = number_format(fake()->randomFloat(2, 1, 200), 2, '.', '');
        $subtotal = number_format((float) $quantity * (float) $unitPrice, 2, '.', '');
        $discount = number_format(fake()->randomFloat(2, 0, (float) $subtotal), 2, '.', '');
        $total = number_format((float) $subtotal - (float) $discount, 2, '.', '');

        return [
            'sale_id' => $sale->id,
            'product_id' => $product->getKey(),
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'measurement_unit' => $unit?->abbreviation,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount' => $discount,
            'subtotal' => $subtotal,
            'total' => $total,
        ];
    }
}
