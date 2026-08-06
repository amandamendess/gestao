<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'products';

    protected $primaryKey = 'prod_cod';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'name',
        'description',
        'sku',
        'barcode',
        'product_category_id',
        'measurement_unit_id',
        'cost_price',
        'sale_price',
        'minimum_stock',
        'notes',
        'status',
        'created_by',
        'updated_by',
        // Campos legados mantidos para compatibilidade com o módulo de estoque antigo.
        'usu_cod',
        'prod_name',
        'prod_description',
        'prod_price',
        'prod_status',
        'prod_quantity',
        'prod_date_created',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'minimum_stock' => 'decimal:3',
            'status' => 'boolean',
            'prod_price' => 'decimal:2',
            'prod_status' => 'integer',
            'prod_quantity' => 'integer',
            'prod_date_created' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->sku !== null) {
                $product->sku = strtoupper(preg_replace('/\s+/', '', trim((string) $product->sku)) ?? '');
            }

            if ($product->barcode !== null) {
                $product->barcode = preg_replace('/\D+/', '', (string) $product->barcode) ?? '';
            }
        });

        static::created(function (Product $product): void {
            ProductStock::query()->firstOrCreate(
                ['product_id' => $product->getKey()],
                ['quantity' => 0]
            );
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usu_cod', 'usu_cod');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function measurementUnit(): BelongsTo
    {
        return $this->belongsTo(MeasurementUnit::class, 'measurement_unit_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'usu_cod');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'usu_cod');
    }

    public function stock(): HasOne
    {
        return $this->hasOne(ProductStock::class, 'product_id', 'prod_cod');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id', 'prod_cod');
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

        $digits = preg_replace('/\D+/', '', $search) ?? '';

        return $query->where(function ($builder) use ($search, $digits) {
            $builder
                ->where('name', 'like', '%' . $search . '%')
                ->orWhere('description', 'like', '%' . $search . '%')
                ->orWhere('sku', 'like', '%' . strtoupper($search) . '%')
                ->orWhere('barcode', 'like', '%' . $digits . '%')
                ->orWhereHas('category', fn ($relation) => $relation->where('name', 'like', '%' . $search . '%'))
                ->orWhereHas('measurementUnit', function ($relation) use ($search) {
                    $relation
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('abbreviation', 'like', '%' . strtoupper($search) . '%');
                });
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

    public function scopeOfCategory($query, $categoryId)
    {
        if (! $categoryId) {
            return $query;
        }

        return $query->where('product_category_id', (int) $categoryId);
    }

    public function scopeOfMeasurementUnit($query, $measurementUnitId)
    {
        if (! $measurementUnitId) {
            return $query;
        }

        return $query->where('measurement_unit_id', (int) $measurementUnitId);
    }

    public function scopeOfPriceRange($query, $minPrice, $maxPrice)
    {
        if ($minPrice !== null && $minPrice !== '') {
            $query->where('sale_price', '>=', $minPrice);
        }

        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where('sale_price', '<=', $maxPrice);
        }

        return $query;
    }
}