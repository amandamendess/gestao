<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductStockResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->whenLoaded('product');
        $category = $product?->relationLoaded('category') ? $product->category : null;
        $measurementUnit = $product?->relationLoaded('measurementUnit') ? $product->measurementUnit : null;

        $quantity = (float) $this->quantity;
        $minimumStock = (float) ($product?->minimum_stock ?? 0);

        $status = 'normal';
        $statusLabel = 'Normal';

        if ($quantity <= 0) {
            $status = 'out_of_stock';
            $statusLabel = 'Sem estoque';
        } elseif ($minimumStock > 0 && $quantity <= $minimumStock) {
            $status = 'low_stock';
            $statusLabel = 'Estoque baixo';
        }

        return [
            'id' => $this->id,
            'product' => $product ? [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'status' => (bool) $product->status,
                'status_label' => $product->status ? 'Ativo' : 'Inativo',
            ] : null,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
            ] : null,
            'measurement_unit' => $measurementUnit ? [
                'id' => $measurementUnit->id,
                'name' => $measurementUnit->name,
                'abbreviation' => $measurementUnit->abbreviation,
                'allows_decimal' => (bool) $measurementUnit->allows_decimal,
            ] : null,
            'quantity' => $this->quantity,
            'minimum_stock' => number_format($minimumStock, 3, '.', ''),
            'stock_status' => $status,
            'stock_status_label' => $statusLabel,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
