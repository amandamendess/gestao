<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Draft = 'draft';
    case Ordered = 'ordered';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Ordered => 'Pedido realizado',
            self::PartiallyReceived => 'Recebida parcialmente',
            self::Received => 'Recebida',
            self::Cancelled => 'Cancelada',
        };
    }
}
