<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeasurementUnit extends Model
{
    /** @use HasFactory<\Database\Factories\MeasurementUnitFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'abbreviation',
        'description',
        'allows_decimal',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'allows_decimal' => 'boolean',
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

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function ($builder) use ($search) {
            $builder
                ->where('name', 'like', '%' . $search . '%')
                ->orWhere('abbreviation', 'like', '%' . strtoupper($search) . '%')
                ->orWhere('description', 'like', '%' . $search . '%');
        });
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

    public function scopeOfAllowsDecimal($query, $allowsDecimal)
    {
        if ($allowsDecimal === null || $allowsDecimal === '' || $allowsDecimal === 'all') {
            return $query;
        }

        if (in_array($allowsDecimal, [true, '1', 1, 'true'], true)) {
            return $query->where('allows_decimal', true);
        }

        if (in_array($allowsDecimal, [false, '0', 0, 'false'], true)) {
            return $query->where('allows_decimal', false);
        }

        return $query;
    }
}
