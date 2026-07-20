<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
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
            'sort_by' => ['nullable', 'in:name,created_at,updated_at,city'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $customers = Customer::query()
            ->search($validated['search'] ?? null)
            ->ofType($validated['type'] ?? null)
            ->ofStatus($validated['status'] ?? null)
            ->ofState($validated['state'] ?? null)
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->appends($request->query());

        return CustomerResource::collection($customers)->additional([
            'status' => 'ok',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $data = $request->sanitized();
        $authId = (int) $request->user()->usu_cod;

        $data['created_by'] = $authId;
        $data['updated_by'] = $authId;

        $customer = Customer::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Cliente cadastrado com sucesso.',
            'result' => new CustomerResource($customer),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'result' => new CustomerResource($customer),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $data = $request->sanitized();
        $data['updated_by'] = (int) $request->user()->usu_cod;

        $customer->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Cliente atualizado com sucesso.',
            'result' => new CustomerResource($customer->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Cliente excluido com sucesso.',
        ]);
    }

    public function changeStatus(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        $customer->update([
            'status' => (bool) $validated['status'],
            'updated_by' => (int) $request->user()->usu_cod,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $customer->status ? 'Cliente ativado com sucesso.' : 'Cliente inativado com sucesso.',
            'result' => new CustomerResource($customer->fresh()),
        ]);
    }
}
