<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $category = $this->whenLoaded('category');
        $measurementUnit = $this->whenLoaded('measurementUnit');
        $stock = $this->relationLoaded('stock') ? $this->stock : null;

        $stockQuantity = (float) ($stock?->quantity ?? 0);
        $minimumStock = (float) ($this->minimum_stock ?? 0);
        $stockStatus = 'normal';
        $stockStatusLabel = 'Normal';

        if ($stockQuantity <= 0) {
            $stockStatus = 'out_of_stock';
            $stockStatusLabel = 'Sem estoque';
        } elseif ($minimumStock > 0 && $stockQuantity <= $minimumStock) {
            $stockStatus = 'low_stock';
            $stockStatusLabel = 'Estoque baixo';
        }

        $recentMovements = [];

        if ($this->relationLoaded('stockMovements')) {
            $recentMovements = $this->stockMovements->map(function ($movement) {
                return [
                    'id' => $movement->id,
                    'type' => $movement->type,
                    'type_label' => $movement->typeLabel(),
                    'quantity' => $movement->quantity,
                    'previous_stock' => $movement->previous_stock,
                    'new_stock' => $movement->new_stock,
                    'reason' => $movement->reason,
                    'notes' => $movement->notes,
                    'user' => $movement->relationLoaded('user') && $movement->user ? [
                        'id' => $movement->user->usu_cod,
                        'name' => $movement->user->usu_name,
                    ] : null,
                    'created_at' => $movement->created_at?->toISOString(),
                ];
            })->values();
        }

        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'description' => $this->description,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'status' => (bool) $category->status,
            ] : null,
            'measurement_unit' => $measurementUnit ? [
                'id' => $measurementUnit->id,
                'name' => $measurementUnit->name,
                'abbreviation' => $measurementUnit->abbreviation,
                'allows_decimal' => (bool) $measurementUnit->allows_decimal,
                'status' => (bool) $measurementUnit->status,
            ] : null,
            'cost_price' => $this->cost_price,
            'sale_price' => $this->sale_price,
            'minimum_stock' => $this->minimum_stock,
            'current_stock' => number_format($stockQuantity, 3, '.', ''),
            'stock_status' => $stockStatus,
            'stock_status_label' => $stockStatusLabel,
            'stock_updated_at' => $stock?->updated_at?->toISOString(),
            'notes' => $this->notes,
            'status' => (bool) $this->status,
            'status_label' => $this->status ? 'Ativo' : 'Inativo',
            'recent_stock_movements' => $recentMovements,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
