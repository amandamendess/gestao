<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userId = User::query()->inRandomOrder()->value('usu_cod');

        if (! $userId) {
            return;
        }

        $service = app(StockService::class);

        Product::query()
            ->with(['measurementUnit:id,allows_decimal'])
            ->whereNull('deleted_at')
            ->chunkById(100, function ($products) use ($service, $userId) {
                foreach ($products as $product) {
                    $alreadySeeded = StockMovement::query()
                        ->where('product_id', $product->getKey())
                        ->where('source_type', 'seeder:stock')
                        ->exists();

                    if ($alreadySeeded) {
                        continue;
                    }

                    $quantity = $product->measurementUnit?->allows_decimal
                        ? number_format(fake()->randomFloat(3, 0, 40), 3, '.', '')
                        : (string) fake()->numberBetween(0, 40);

                    if ((float) $quantity <= 0) {
                        continue;
                    }

                    $service->createEntry($product, [
                        'quantity' => $quantity,
                        'reason' => 'Carga inicial de estoque',
                        'notes' => 'Movimentação gerada pelo seeder opcional.',
                        'unit_cost' => number_format(fake()->randomFloat(2, 0, 200), 2, '.', ''),
                        'source_type' => 'seeder:stock',
                        'source_id' => $product->getKey(),
                    ], $userId);
                }
            }, 'prod_cod', 'prod_cod');
    }
}
