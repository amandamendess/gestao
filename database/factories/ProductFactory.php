<?php

namespace Database\Factories;

use App\Models\MeasurementUnit;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $userId = User::query()->inRandomOrder()->value('usu_cod')
            ?? User::factory()->create([
                'usu_name' => 'Factory User ' . uniqid(),
                'usu_email' => 'factory_' . uniqid() . '@erp.test',
                'usu_password' => 'password',
                'usu_cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
                'usu_status' => 1,
                'usu_date_created' => now(),
            ])->usu_cod;

        $categoryId = ProductCategory::query()->inRandomOrder()->value('id')
            ?? ProductCategory::factory()->create(['status' => true])->id;

        $unit = MeasurementUnit::query()->inRandomOrder()->first()
            ?? MeasurementUnit::factory()->create(['status' => true]);

        $minimumStock = $unit->allows_decimal
            ? fake()->randomFloat(3, 0, 250)
            : fake()->numberBetween(0, 250);

        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->boolean(70) ? fake()->sentence() : null,
            'sku' => strtoupper('PRD-' . fake()->unique()->numerify('####')),
            'barcode' => fake()->boolean(70) ? fake()->unique()->numerify('###########') : null,
            'product_category_id' => $categoryId,
            'measurement_unit_id' => $unit->id,
            'cost_price' => fake()->randomFloat(2, 0, 500),
            'sale_price' => fake()->randomFloat(2, 0, 800),
            'minimum_stock' => $minimumStock,
            'notes' => fake()->boolean(40) ? fake()->sentence() : null,
            'status' => fake()->boolean(80),
            'created_by' => $userId,
            'updated_by' => $userId,
            'usu_cod' => $userId,
            'prod_name' => fake()->words(2, true),
            'prod_description' => fake()->sentence(),
            'prod_price' => fake()->randomFloat(2, 0, 800),
            'prod_status' => 1,
            'prod_quantity' => fake()->numberBetween(0, 100),
            'prod_date_created' => now(),
        ];
    }
}
