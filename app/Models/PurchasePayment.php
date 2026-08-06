<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchasePayment extends Model
{
    /** @use HasFactory<\Database\Factories\PurchasePaymentFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_METHODS = [
        'cash',
        'pix',
        'credit_card',
        'debit_card',
        'bank_transfer',
        'bank_slip',
        'other',
    ];

    protected $fillable = [
        'purchase_id',
        'payment_method',
        'amount',
        'due_date',
        'paid_at',
        'status',
        'installment_number',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'usu_cod');
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Dinheiro',
            'pix' => 'PIX',
            'credit_card' => 'Cartão de crédito',
            'debit_card' => 'Cartão de débito',
            'bank_transfer' => 'Transferência bancária',
            'bank_slip' => 'Boleto bancário',
            'other' => 'Outro',
            default => 'Não informado',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pendente',
            self::STATUS_PAID => 'Pago',
            self::STATUS_CANCELLED => 'Cancelado',
            default => 'Não informado',
        };
    }
}
