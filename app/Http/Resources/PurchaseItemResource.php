<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseItemResource extends JsonResource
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
            'purchase_id' => $this->purchase_id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'product_sku' => $this->product_sku,
            'measurement_unit' => $this->measurement_unit,
            'quantity' => $this->quantity,
            'received_quantity' => $this->received_quantity,
            'pending_quantity' => number_format(max((float) $this->quantity - (float) $this->received_quantity, 0), 3, '.', ''),
            'unit_cost' => $this->unit_cost,
            'discount' => $this->discount,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'product' => $this->whenLoaded('product', function () {
                return $this->product ? [
                    'id' => $this->product->getKey(),
                    'name' => $this->product->name,
                    'sku' => $this->product->sku,
                    'status' => (bool) $this->product->status,
                    'cost_price' => $this->product->cost_price,
                    'measurement_unit' => $this->product->measurementUnit ? [
                        'id' => $this->product->measurementUnit->id,
                        'name' => $this->product->measurementUnit->name,
                        'abbreviation' => $this->product->measurementUnit->abbreviation,
                        'allows_decimal' => (bool) $this->product->measurementUnit->allows_decimal,
                    ] : null,
                ] : null;
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
