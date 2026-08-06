<?php

namespace App\Models;

use App\Enums\PurchasePaymentStatus;
use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    /** @use HasFactory<\Database\Factories\PurchaseFactory> */
    use HasFactory;

    protected $fillable = [
        'number',
        'supplier_id',
        'status',
        'payment_status',
        'purchase_date',
        'expected_delivery_date',
        'received_at',
        'subtotal',
        'discount',
        'surcharge',
        'freight',
        'total',
        'amount_paid',
        'notes',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
        'updated_by',
        'received_by',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'payment_status' => PurchasePaymentStatus::class,
            'purchase_date' => 'date',
            'expected_delivery_date' => 'date',
            'received_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'surcharge' => 'decimal:2',
            'freight' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class, 'purchase_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'usu_cod');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'usu_cod');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by', 'usu_cod');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by', 'usu_cod');
    }

    public function pendingAmount(): string
    {
        $pending = (float) $this->total - (float) $this->amount_paid;

        return number_format(max($pending, 0), 2, '.', '');
    }

    public function statusLabel(): string
    {
        $status = $this->status;

        if ($status instanceof PurchaseStatus) {
            return $status->label();
        }

        return PurchaseStatus::tryFrom((string) $status)?->label() ?? 'Não informado';
    }

    public function paymentStatusLabel(): string
    {
        $status = $this->payment_status;

        if ($status instanceof PurchasePaymentStatus) {
            return $status->label();
        }

        return PurchasePaymentStatus::tryFrom((string) $status)?->label() ?? 'Não informado';
    }
}
