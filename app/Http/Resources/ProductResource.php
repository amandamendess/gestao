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
            'notes' => $this->notes,
            'status' => (bool) $this->status,
            'status_label' => $this->status ? 'Ativo' : 'Inativo',
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
