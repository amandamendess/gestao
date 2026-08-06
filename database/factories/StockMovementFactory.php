<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StockMovement>
 */
class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $product = Product::query()->inRandomOrder()->first() ?? Product::factory()->create();

        $stock = ProductStock::query()->firstOrCreate(
            ['product_id' => $product->getKey()],
            ['quantity' => 0]
        );

        $type = fake()->randomElement([
            StockMovement::TYPE_ENTRY,
            StockMovement::TYPE_EXIT,
            StockMovement::TYPE_ADJUSTMENT,
        ]);

        $previous = (float) $stock->quantity;
        $amount = (float) fake()->randomFloat(3, 0.001, 30);

        if ($type === StockMovement::TYPE_EXIT && $previous <= 0) {
            $type = StockMovement::TYPE_ENTRY;
        }

        if ($type === StockMovement::TYPE_EXIT) {
            $amount = min($amount, $previous);
            $new = $previous - $amount;
        } elseif ($type === StockMovement::TYPE_ENTRY) {
            $new = $previous + $amount;
        } else {
            $new = (float) fake()->randomFloat(3, 0, 60);
            $amount = abs($new - $previous);
        }

        $userId = User::query()->inRandomOrder()->value('usu_cod');

        return [
            'product_id' => $product->getKey(),
            'type' => $type,
            'quantity' => number_format($amount, 3, '.', ''),
            'previous_stock' => number_format($previous, 3, '.', ''),
            'new_stock' => number_format($new, 3, '.', ''),
            'unit_cost' => fake()->boolean(60) ? fake()->randomFloat(2, 0, 300) : null,
            'reason' => fake()->randomElement(['Correção', 'Contagem de inventário', 'Outro', 'Consumo interno']),
            'notes' => fake()->boolean(35) ? fake()->sentence() : null,
            'source_type' => null,
            'source_id' => null,
            'created_by' => $userId,
        ];
    }
}
