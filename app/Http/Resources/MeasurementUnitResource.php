<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeasurementUnitResource extends JsonResource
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
            'name' => $this->name,
            'abbreviation' => $this->abbreviation,
            'description' => $this->description,
            'allows_decimal' => (bool) $this->allows_decimal,
            'allows_decimal_label' => $this->allows_decimal ? 'Permite quantidade fracionada' : 'Nao permite quantidade fracionada',
            'status' => (bool) $this->status,
            'status_label' => $this->status ? 'Ativa' : 'Inativa',
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
