<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'product_sku' => $this->product_sku,
            'measurement_unit' => $this->measurement_unit,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'discount' => $this->discount,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'product' => $this->whenLoaded('product', function () {
                $unit = $this->product?->relationLoaded('measurementUnit') ? $this->product->measurementUnit : null;

                return [
                    'id' => $this->product?->getKey(),
                    'name' => $this->product?->name,
                    'sku' => $this->product?->sku,
                    'measurement_unit' => $unit ? [
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'abbreviation' => $unit->abbreviation,
                        'allows_decimal' => (bool) $unit->allows_decimal,
                    ] : null,
                ];
            }),
        ];
    }
}
