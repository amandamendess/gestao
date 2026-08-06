<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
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
            'number' => $this->number,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->statusLabel(),
            'sale_date' => $this->sale_date?->toDateString(),
            'customer' => $this->whenLoaded('customer', function () {
                return $this->customer ? [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                    'document' => $this->customer->document,
                    'status' => (bool) $this->customer->status,
                ] : null;
            }),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'surcharge' => $this->surcharge,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'pending_amount' => $this->pendingAmount(),
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items', fn () => $this->items_count),
            'items' => $this->whenLoaded('items', fn () => SaleItemResource::collection($this->items)),
            'payments' => $this->whenLoaded('payments', fn () => SalePaymentResource::collection($this->payments)),
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancellation_reason' => $this->cancellation_reason,
            'created_by' => $this->whenLoaded('creator', function () {
                return $this->creator ? [
                    'id' => $this->creator->usu_cod,
                    'name' => $this->creator->usu_name,
                ] : null;
            }),
            'updated_by' => $this->whenLoaded('updater', function () {
                return $this->updater ? [
                    'id' => $this->updater->usu_cod,
                    'name' => $this->updater->usu_name,
                ] : null;
            }),
            'cancelled_by' => $this->whenLoaded('cancelledBy', function () {
                return $this->cancelledBy ? [
                    'id' => $this->cancelledBy->usu_cod,
                    'name' => $this->cancelledBy->usu_name,
                ] : null;
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
