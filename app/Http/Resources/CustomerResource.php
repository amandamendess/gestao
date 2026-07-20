<?php

namespace App\Http\Resources;

use App\Support\BrazilianDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            'type' => $this->type,
            'type_label' => $this->type === 'company' ? 'Pessoa jurídica' : 'Pessoa física',
            'name' => $this->name,
            'trade_name' => $this->trade_name,
            'document' => $this->document,
            'formatted_document' => BrazilianDocument::format((string) $this->document),
            'state_registration' => $this->state_registration,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'address' => [
                'zip_code' => $this->zip_code,
                'street' => $this->street,
                'number' => $this->number,
                'complement' => $this->complement,
                'neighborhood' => $this->neighborhood,
                'city' => $this->city,
                'state' => $this->state,
            ],
            'notes' => $this->notes,
            'status' => (bool) $this->status,
            'status_label' => $this->status ? 'Ativo' : 'Inativo',
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
