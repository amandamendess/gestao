<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->whenLoaded('product');
        $measurementUnit = $product?->relationLoaded('measurementUnit') ? $product->measurementUnit : null;
        $user = $this->whenLoaded('user');

        return [
            'id' => $this->id,
            'product' => $product ? [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
            ] : null,
            'measurement_unit' => $measurementUnit ? [
                'id' => $measurementUnit->id,
                'name' => $measurementUnit->name,
                'abbreviation' => $measurementUnit->abbreviation,
                'allows_decimal' => (bool) $measurementUnit->allows_decimal,
            ] : null,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'quantity' => $this->quantity,
            'previous_stock' => $this->previous_stock,
            'new_stock' => $this->new_stock,
            'unit_cost' => $this->unit_cost,
            'reason' => $this->reason,
            'notes' => $this->notes,
            'user' => $user ? [
                'id' => $user->usu_cod,
                'name' => $user->usu_name,
            ] : null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
