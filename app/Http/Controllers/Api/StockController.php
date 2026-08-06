<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Requests\StoreStockEntryRequest;
use App\Http\Requests\StoreStockExitRequest;
use App\Http\Resources\ProductStockResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'measurement_unit_id' => ['nullable', 'integer', 'exists:measurement_units,id'],
            'product_status' => ['nullable', 'in:all,active,inactive,1,0,true,false'],
            'stock_status' => ['nullable', 'in:all,out_of_stock,low_stock,normal'],
            'sort_by' => ['nullable', 'in:product_name,sku,quantity,minimum_stock,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $sortByMap = [
            'product_name' => 'products.name',
            'sku' => 'products.sku',
            'quantity' => 'product_stocks.quantity',
            'minimum_stock' => 'products.minimum_stock',
            'updated_at' => 'product_stocks.updated_at',
        ];

        $sortColumn = $sortByMap[$validated['sort_by'] ?? 'product_name'];
        $sortDir = $validated['sort_dir'] ?? 'asc';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $query = ProductStock::query()
            ->select('product_stocks.*')
            ->join('products', 'products.prod_cod', '=', 'product_stocks.product_id')
            ->with([
                'product.category:id,name',
                'product.measurementUnit:id,name,abbreviation,allows_decimal',
            ])
            ->whereNull('products.deleted_at')
            ->when(($validated['search'] ?? null), function ($builder, $search) {
                $digits = preg_replace('/\D+/', '', (string) $search) ?? '';

                $builder->where(function ($inner) use ($search, $digits) {
                    $inner->where('products.name', 'like', '%' . $search . '%')
                        ->orWhere('products.sku', 'like', '%' . strtoupper($search) . '%')
                        ->orWhere('products.barcode', 'like', '%' . $digits . '%')
                        ->orWhereHas('product.category', fn ($category) => $category->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when(($validated['category_id'] ?? null), fn ($builder, $categoryId) => $builder->where('products.product_category_id', (int) $categoryId))
            ->when(($validated['measurement_unit_id'] ?? null), fn ($builder, $unitId) => $builder->where('products.measurement_unit_id', (int) $unitId))
            ->when(($validated['product_status'] ?? 'all') !== 'all', function ($builder) use ($validated) {
                $status = $validated['product_status'];
                $isActive = in_array($status, [true, '1', 1, 'true', 'active'], true);

                $builder->where('products.status', $isActive);
            })
            ->when(($validated['stock_status'] ?? 'all') !== 'all', function ($builder) use ($validated) {
                $status = $validated['stock_status'];

                if ($status === 'out_of_stock') {
                    $builder->where('product_stocks.quantity', '<=', 0);

                    return;
                }

                if ($status === 'low_stock') {
                    $builder->where('product_stocks.quantity', '>', 0)
                        ->whereColumn('product_stocks.quantity', '<=', 'products.minimum_stock')
                        ->where('products.minimum_stock', '>', 0);

                    return;
                }

                $builder->where(function ($normal) {
                    $normal->where(function ($minZero) {
                        $minZero->where('products.minimum_stock', '=', 0)
                            ->where('product_stocks.quantity', '>', 0);
                    })->orWhere(function ($aboveMin) {
                        $aboveMin->where('products.minimum_stock', '>', 0)
                            ->whereColumn('product_stocks.quantity', '>', 'products.minimum_stock');
                    });
                });
            })
            ->orderBy($sortColumn, $sortDir);

        $paginated = $query->paginate($perPage)->appends($request->query());

        $summary = ProductStock::query()
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('SUM(CASE WHEN product_stocks.quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN product_stocks.quantity > 0 AND products.minimum_stock > 0 AND product_stocks.quantity <= products.minimum_stock THEN 1 ELSE 0 END) as low_stock')
            ->join('products', 'products.prod_cod', '=', 'product_stocks.product_id')
            ->whereNull('products.deleted_at')
            ->first();

        $total = (int) ($summary?->total_products ?? 0);
        $outOfStock = (int) ($summary?->out_of_stock ?? 0);
        $lowStock = (int) ($summary?->low_stock ?? 0);

        return response()->json([
            'status' => 'ok',
            'data' => ProductStockResource::collection($paginated->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
            'summary' => [
                'total_products' => $total,
                'out_of_stock' => $outOfStock,
                'low_stock' => $lowStock,
                'normal' => max($total - $outOfStock - $lowStock, 0),
            ],
        ]);
    }

    public function product(Product $product): JsonResponse
    {
        $stock = ProductStock::query()
            ->with([
                'product.category:id,name',
                'product.measurementUnit:id,name,abbreviation,allows_decimal',
            ])
            ->firstOrCreate(
                ['product_id' => $product->getKey()],
                ['quantity' => 0]
            );

        return response()->json([
            'status' => 'ok',
            'result' => new ProductStockResource($stock),
        ]);
    }

    public function movements(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'integer', 'exists:products,prod_cod'],
            'type' => ['nullable', 'in:entry,exit,adjustment'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer', 'exists:users,usu_cod'],
            'sort_by' => ['nullable', 'in:created_at,quantity,type'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $sortByMap = [
            'created_at' => 'stock_movements.created_at',
            'quantity' => 'stock_movements.quantity',
            'type' => 'stock_movements.type',
        ];

        $sortColumn = $sortByMap[$validated['sort_by'] ?? 'created_at'];
        $sortDir = $validated['sort_dir'] ?? 'desc';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $query = StockMovement::query()
            ->with([
                'product:prod_cod,name,sku,measurement_unit_id',
                'product.measurementUnit:id,name,abbreviation,allows_decimal',
                'user:usu_cod,usu_name',
            ])
            ->when(($validated['search'] ?? null), function ($builder, $search) {
                $builder->where(function ($inner) use ($search) {
                    $inner->where('reason', 'like', '%' . $search . '%')
                        ->orWhere('notes', 'like', '%' . $search . '%')
                        ->orWhereHas('product', function ($productQuery) use ($search) {
                            $productQuery->where('name', 'like', '%' . $search . '%')
                                ->orWhere('sku', 'like', '%' . strtoupper($search) . '%');
                        });
                });
            })
            ->when(($validated['product_id'] ?? null), fn ($builder, $productId) => $builder->where('product_id', (int) $productId))
            ->when(($validated['type'] ?? null), fn ($builder, $type) => $builder->where('type', $type))
            ->when(($validated['date_from'] ?? null), fn ($builder, $dateFrom) => $builder->whereDate('created_at', '>=', $dateFrom))
            ->when(($validated['date_to'] ?? null), fn ($builder, $dateTo) => $builder->whereDate('created_at', '<=', $dateTo))
            ->when(($validated['user_id'] ?? null), fn ($builder, $userId) => $builder->where('created_by', (int) $userId))
            ->orderBy($sortColumn, $sortDir)
            ->orderByDesc('id');

        $paginated = $query->paginate($perPage)->appends($request->query());

        return response()->json([
            'status' => 'ok',
            'data' => StockMovementResource::collection($paginated->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    public function entry(StoreStockEntryRequest $request): JsonResponse
    {
        $product = Product::query()
            ->with('measurementUnit:id,allows_decimal')
            ->findOrFail((int) $request->sanitized()['product_id']);

        $result = $this->stockService->createEntry($product, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Entrada de estoque registrada com sucesso.',
            'stock' => new ProductStockResource($result['stock']->load(['product.category:id,name', 'product.measurementUnit:id,name,abbreviation,allows_decimal'])),
            'movement' => new StockMovementResource($result['movement']),
        ], 201);
    }

    public function exit(StoreStockExitRequest $request): JsonResponse
    {
        $product = Product::query()
            ->with('measurementUnit:id,allows_decimal')
            ->findOrFail((int) $request->sanitized()['product_id']);

        $result = $this->stockService->createExit($product, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Saída de estoque registrada com sucesso.',
            'stock' => new ProductStockResource($result['stock']->load(['product.category:id,name', 'product.measurementUnit:id,name,abbreviation,allows_decimal'])),
            'movement' => new StockMovementResource($result['movement']),
        ], 201);
    }

    public function adjustment(StoreStockAdjustmentRequest $request): JsonResponse
    {
        $product = Product::query()
            ->with('measurementUnit:id,allows_decimal')
            ->findOrFail((int) $request->sanitized()['product_id']);

        $result = $this->stockService->createAdjustment($product, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Estoque ajustado com sucesso.',
            'difference' => $result['difference'],
            'stock' => new ProductStockResource($result['stock']->load(['product.category:id,name', 'product.measurementUnit:id,name,abbreviation,allows_decimal'])),
            'movement' => new StockMovementResource($result['movement']),
        ], 201);
    }

    public function productOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $search = $validated['search'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 15);

        $paginated = Product::query()
            ->select('prod_cod', 'name', 'sku', 'barcode', 'measurement_unit_id', 'status')
            ->with([
                'measurementUnit:id,name,abbreviation,allows_decimal',
                'stock:id,product_id,quantity',
            ])
            ->whereNull('deleted_at')
            ->when($search, function ($builder, $value) {
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                $builder->where(function ($inner) use ($value, $digits) {
                    $inner->where('name', 'like', '%' . $value . '%')
                        ->orWhere('sku', 'like', '%' . strtoupper($value) . '%')
                        ->orWhere('barcode', 'like', '%' . $digits . '%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->appends($request->query());

        $data = $paginated->getCollection()->map(function (Product $product) {
            $stockQuantity = (string) ($product->stock?->quantity ?? '0.000');
            $unit = $product->measurementUnit;
            $unitAbbreviation = $unit?->abbreviation ?? '';

            return [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'status' => (bool) $product->status,
                'measurement_unit' => $unit ? [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'abbreviation' => $unit->abbreviation,
                    'allows_decimal' => (bool) $unit->allows_decimal,
                ] : null,
                'current_stock' => $stockQuantity,
                'label' => trim(sprintf('%s — %s — %s %s', $product->name, $product->sku, $stockQuantity, $unitAbbreviation)),
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }
}
