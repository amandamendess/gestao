<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /** @use HasFactory<\Database\Factories\SaleFactory> */
    use HasFactory;

    protected $fillable = [
        'number',
        'customer_id',
        'status',
        'sale_date',
        'subtotal',
        'discount',
        'surcharge',
        'total',
        'amount_paid',
        'notes',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
        'updated_by',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'sale_date' => 'date',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'surcharge' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class, 'sale_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'usu_cod');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'usu_cod');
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

        if ($status instanceof SaleStatus) {
            return $status->label();
        }

        return SaleStatus::tryFrom((string) $status)?->label() ?? 'Não informado';
    }
}
