<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    /** @use HasFactory<\Database\Factories\SupplierFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'name',
        'trade_name',
        'document',
        'state_registration',
        'email',
        'phone',
        'mobile',
        'contact_name',
        'contact_email',
        'contact_phone',
        'zip_code',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'payment_terms',
        'notes',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'usu_cod');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'usu_cod');
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        $normalized = preg_replace('/\D+/', '', $search) ?? '';

        return $query->where(function ($builder) use ($search, $normalized) {
            $builder
                ->where('name', 'like', '%' . $search . '%')
                ->orWhere('trade_name', 'like', '%' . $search . '%')
                ->orWhere('document', 'like', '%' . $normalized . '%')
                ->orWhere('email', 'like', '%' . $search . '%')
                ->orWhere('phone', 'like', '%' . $normalized . '%')
                ->orWhere('mobile', 'like', '%' . $normalized . '%')
                ->orWhere('contact_name', 'like', '%' . $search . '%')
                ->orWhere('contact_email', 'like', '%' . $search . '%')
                ->orWhere('contact_phone', 'like', '%' . $normalized . '%');
        });
    }

    public function scopeOfType($query, ?string $type)
    {
        if (! $type) {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeOfStatus($query, $status)
    {
        if ($status === null || $status === '' || $status === 'all') {
            return $query;
        }

        if (in_array($status, [true, '1', 1, 'true', 'active'], true)) {
            return $query->where('status', true);
        }

        if (in_array($status, [false, '0', 0, 'false', 'inactive'], true)) {
            return $query->where('status', false);
        }

        return $query;
    }

    public function scopeOfState($query, ?string $state)
    {
        if (! $state) {
            return $query;
        }

        return $query->where('state', strtoupper($state));
    }

    public function scopeOfCity($query, ?string $city)
    {
        if (! $city) {
            return $query;
        }

        return $query->where('city', 'like', '%' . $city . '%');
    }
}
