<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductCategoryRequest;
use App\Http\Requests\UpdateProductCategoryRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive,all,1,0,true,false'],
            'sort_by' => ['nullable', 'in:name,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $categories = ProductCategory::query()
            ->search($validated['search'] ?? null)
            ->ofStatus($validated['status'] ?? null)
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->appends($request->query());

        return ProductCategoryResource::collection($categories)->additional([
            'status' => 'ok',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductCategoryRequest $request): JsonResponse
    {
        $data = $request->sanitized();
        $authId = (int) $request->user()->usu_cod;

        $data['created_by'] = $authId;
        $data['updated_by'] = $authId;

        $category = ProductCategory::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Categoria cadastrada com sucesso.',
            'result' => new ProductCategoryResource($category),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ProductCategory $productCategory): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'result' => new ProductCategoryResource($productCategory),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductCategoryRequest $request, ProductCategory $productCategory): JsonResponse
    {
        $data = $request->sanitized();
        $data['updated_by'] = (int) $request->user()->usu_cod;

        $productCategory->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Categoria atualizada com sucesso.',
            'result' => new ProductCategoryResource($productCategory->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ProductCategory $productCategory): JsonResponse
    {
        $productCategory->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Categoria excluida com sucesso.',
        ]);
    }

    public function changeStatus(Request $request, ProductCategory $productCategory): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        $productCategory->update([
            'status' => (bool) $validated['status'],
            'updated_by' => (int) $request->user()->usu_cod,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $productCategory->status ? 'Categoria ativada com sucesso.' : 'Categoria inativada com sucesso.',
            'result' => new ProductCategoryResource($productCategory->fresh()),
        ]);
    }
}
