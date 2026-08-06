<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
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
            'payment_status' => $this->payment_status?->value ?? (string) $this->payment_status,
            'payment_status_label' => $this->paymentStatusLabel(),
            'purchase_date' => $this->purchase_date?->toDateString(),
            'expected_delivery_date' => $this->expected_delivery_date?->toDateString(),
            'supplier' => $this->whenLoaded('supplier', function () {
                return $this->supplier ? [
                    'id' => $this->supplier->id,
                    'name' => $this->supplier->name,
                    'trade_name' => $this->supplier->trade_name,
                    'document' => $this->supplier->document,
                    'status' => (bool) $this->supplier->status,
                ] : null;
            }),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'surcharge' => $this->surcharge,
            'freight' => $this->freight,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'pending_amount' => $this->pendingAmount(),
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items', fn () => $this->items_count),
            'items' => $this->whenLoaded('items', fn () => PurchaseItemResource::collection($this->items)),
            'payments' => $this->whenLoaded('payments', fn () => PurchasePaymentResource::collection($this->payments)),
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'received_at' => $this->received_at?->toISOString(),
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
            'received_by' => $this->whenLoaded('receivedBy', function () {
                return $this->receivedBy ? [
                    'id' => $this->receivedBy->usu_cod,
                    'name' => $this->receivedBy->usu_name,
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
