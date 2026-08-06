<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function createEntry(Product $product, array $data, int $userId): array
    {
        $quantity = (float) $data['quantity'];

        $this->assertValidQuantityForUnit($product, $quantity, 'quantity');

        return $this->persistMovement(
            product: $product,
            type: StockMovement::TYPE_ENTRY,
            quantity: $quantity,
            reason: (string) $data['reason'],
            notes: $data['notes'] ?? null,
            userId: $userId,
            unitCost: isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
            sourceType: $data['source_type'] ?? null,
            sourceId: isset($data['source_id']) ? (int) $data['source_id'] : null,
        );
    }

    public function createExit(Product $product, array $data, int $userId): array
    {
        if (! (bool) $product->status) {
            throw ValidationException::withMessages([
                'product_id' => 'Produtos inativos não podem receber saída manual de estoque.',
            ]);
        }

        $quantity = (float) $data['quantity'];

        $this->assertValidQuantityForUnit($product, $quantity, 'quantity');

        return $this->persistMovement(
            product: $product,
            type: StockMovement::TYPE_EXIT,
            quantity: $quantity,
            reason: (string) $data['reason'],
            notes: $data['notes'] ?? null,
            userId: $userId,
            sourceType: $data['source_type'] ?? null,
            sourceId: isset($data['source_id']) ? (int) $data['source_id'] : null,
        );
    }

    public function createAdjustment(Product $product, array $data, int $userId): array
    {
        $newStock = (float) $data['new_stock'];

        $this->assertValidQuantityForUnit($product, $newStock, 'new_stock');

        return DB::transaction(function () use ($product, $newStock, $data, $userId) {
            $stock = ProductStock::query()
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                $stock = ProductStock::query()->create([
                    'product_id' => $product->getKey(),
                    'quantity' => 0,
                ]);
            }

            $previousStock = (float) $stock->quantity;
            $difference = $newStock - $previousStock;
            $movementQuantity = abs($difference);

            $movement = StockMovement::query()->create([
                'product_id' => $product->getKey(),
                'type' => StockMovement::TYPE_ADJUSTMENT,
                'quantity' => number_format($movementQuantity, 3, '.', ''),
                'previous_stock' => number_format($previousStock, 3, '.', ''),
                'new_stock' => number_format($newStock, 3, '.', ''),
                'reason' => (string) $data['reason'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $stock->update([
                'quantity' => number_format($newStock, 3, '.', ''),
            ]);

            return [
                'stock' => $stock->fresh(['product']),
                'movement' => $movement->fresh(['product', 'user']),
                'difference' => number_format($difference, 3, '.', ''),
            ];
        });
    }

    private function persistMovement(
        Product $product,
        string $type,
        float $quantity,
        string $reason,
        ?string $notes,
        int $userId,
        ?float $unitCost = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
    ): array {
        return DB::transaction(function () use ($product, $type, $quantity, $reason, $notes, $userId, $unitCost, $sourceType, $sourceId) {
            $stock = ProductStock::query()
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                $stock = ProductStock::query()->create([
                    'product_id' => $product->getKey(),
                    'quantity' => 0,
                ]);
            }

            $previousStock = (float) $stock->quantity;
            $newStock = $type === StockMovement::TYPE_ENTRY
                ? $previousStock + $quantity
                : $previousStock - $quantity;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'A quantidade informada é maior que o saldo disponível.',
                ]);
            }

            $movement = StockMovement::query()->create([
                'product_id' => $product->getKey(),
                'type' => $type,
                'quantity' => number_format($quantity, 3, '.', ''),
                'previous_stock' => number_format($previousStock, 3, '.', ''),
                'new_stock' => number_format($newStock, 3, '.', ''),
                'unit_cost' => $unitCost !== null ? number_format($unitCost, 2, '.', '') : null,
                'reason' => $reason,
                'notes' => $notes,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'created_by' => $userId,
            ]);

            $stock->update([
                'quantity' => number_format($newStock, 3, '.', ''),
            ]);

            return [
                'stock' => $stock->fresh(['product']),
                'movement' => $movement->fresh(['product', 'user']),
            ];
        });
    }

    private function assertValidQuantityForUnit(Product $product, float $value, string $field): void
    {
        $allowsDecimal = (bool) optional($product->measurementUnit)->allows_decimal;

        if (! $allowsDecimal && floor($value) !== $value) {
            throw ValidationException::withMessages([
                $field => 'A unidade de medida do produto permite apenas quantidades inteiras.',
            ]);
        }
    }
}
