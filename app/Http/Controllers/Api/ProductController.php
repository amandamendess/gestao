<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'measurement_unit_id' => ['nullable', 'integer', 'exists:measurement_units,id'],
            'status' => ['nullable', 'in:active,inactive,all,1,0,true,false'],
            'has_barcode' => ['nullable', 'in:all,1,0,true,false'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort_by' => ['nullable', 'in:name,sku,cost_price,sale_price,minimum_stock,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $products = Product::query()
            ->with(['category:id,name,status', 'measurementUnit:id,name,abbreviation,allows_decimal,status'])
            ->search($validated['search'] ?? null)
            ->ofCategory($validated['product_category_id'] ?? null)
            ->ofMeasurementUnit($validated['measurement_unit_id'] ?? null)
            ->ofStatus($validated['status'] ?? null)
            ->ofPriceRange($validated['min_price'] ?? null, $validated['max_price'] ?? null)
            ->when(($validated['has_barcode'] ?? 'all') !== 'all', function ($query) use ($validated) {
                $hasBarcode = in_array($validated['has_barcode'] ?? null, [true, '1', 1, 'true'], true);

                return $hasBarcode
                    ? $query->whereNotNull('barcode')->where('barcode', '!=', '')
                    : $query->where(function ($inner) {
                        $inner->whereNull('barcode')->orWhere('barcode', '');
                    });
            })
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->appends($request->query());

        return ProductResource::collection($products)->additional([
            'status' => 'ok',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->sanitized();
        $authId = (int) $request->user()->usu_cod;

        $data['usu_cod'] = $authId;
        $data['prod_name'] = $data['name'];
        $data['prod_description'] = $data['description'];
        $data['prod_price'] = $data['sale_price'];
        $data['prod_status'] = $data['status'] ? 1 : 0;
        $data['prod_quantity'] = 0;
        $data['prod_date_created'] = now();
        $data['created_by'] = $authId;
        $data['updated_by'] = $authId;

        $product = Product::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Produto cadastrado com sucesso.',
            'result' => new ProductResource($product->load(['category:id,name,status', 'measurementUnit:id,name,abbreviation,allows_decimal,status'])),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        $product->load([
            'category:id,name,status',
            'measurementUnit:id,name,abbreviation,allows_decimal,status',
            'stock:id,product_id,quantity,updated_at',
            'stockMovements' => fn ($query) => $query
                ->with(['user:usu_cod,usu_name'])
                ->latest('created_at')
                ->latest('id')
                ->limit(5),
        ]);

        return response()->json([
            'status' => 'ok',
            'result' => new ProductResource($product),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->sanitized();
        $data['usu_cod'] = $product->usu_cod ?: (int) $request->user()->usu_cod;
        $data['prod_name'] = $data['name'];
        $data['prod_description'] = $data['description'];
        $data['prod_price'] = $data['sale_price'];
        $data['prod_status'] = $data['status'] ? 1 : 0;
        $data['prod_quantity'] = $product->prod_quantity ?? 0;
        $data['updated_by'] = (int) $request->user()->usu_cod;

        $product->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Produto atualizado com sucesso.',
            'result' => new ProductResource($product->fresh()->load(['category:id,name,status', 'measurementUnit:id,name,abbreviation,allows_decimal,status'])),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Produto excluído com sucesso.',
        ]);
    }

    public function changeStatus(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        $product->update([
            'status' => (bool) $validated['status'],
            'prod_status' => (bool) $validated['status'] ? 1 : 0,
            'updated_by' => (int) $request->user()->usu_cod,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $product->status ? 'Produto ativado com sucesso.' : 'Produto inativado com sucesso.',
            'result' => new ProductResource($product->fresh()->load(['category:id,name,status', 'measurementUnit:id,name,abbreviation,allows_decimal,status'])),
        ]);
    }
}
