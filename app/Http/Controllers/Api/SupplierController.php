<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:individual,company'],
            'status' => ['nullable', 'in:active,inactive,all,1,0,true,false'],
            'state' => ['nullable', 'string', 'size:2'],
            'city' => ['nullable', 'string', 'max:255'],
            'sort_by' => ['nullable', 'in:name,trade_name,city,state,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $suppliers = Supplier::query()
            ->search($validated['search'] ?? null)
            ->ofType($validated['type'] ?? null)
            ->ofStatus($validated['status'] ?? null)
            ->ofState($validated['state'] ?? null)
            ->ofCity($validated['city'] ?? null)
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->appends($request->query());

        return SupplierResource::collection($suppliers)->additional([
            'status' => 'ok',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $data = $request->sanitized();
        $authId = (int) $request->user()->usu_cod;

        $data['created_by'] = $authId;
        $data['updated_by'] = $authId;

        $supplier = Supplier::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Fornecedor cadastrado com sucesso.',
            'result' => new SupplierResource($supplier),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'result' => new SupplierResource($supplier),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $data = $request->sanitized();
        $data['updated_by'] = (int) $request->user()->usu_cod;

        $supplier->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Fornecedor atualizado com sucesso.',
            'result' => new SupplierResource($supplier->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Fornecedor excluido com sucesso.',
        ]);
    }

    public function changeStatus(Request $request, Supplier $supplier): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        $supplier->update([
            'status' => (bool) $validated['status'],
            'updated_by' => (int) $request->user()->usu_cod,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $supplier->status ? 'Fornecedor ativado com sucesso.' : 'Fornecedor inativado com sucesso.',
            'result' => new SupplierResource($supplier->fresh()),
        ]);
    }
}
