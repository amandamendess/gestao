<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMeasurementUnitRequest;
use App\Http\Requests\UpdateMeasurementUnitRequest;
use App\Http\Resources\MeasurementUnitResource;
use App\Models\MeasurementUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeasurementUnitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive,all,1,0,true,false'],
            'allows_decimal' => ['nullable', 'in:all,1,0,true,false'],
            'sort_by' => ['nullable', 'in:name,abbreviation,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDir = $validated['sort_dir'] ?? 'asc';

        $units = MeasurementUnit::query()
            ->search($validated['search'] ?? null)
            ->ofStatus($validated['status'] ?? null)
            ->ofAllowsDecimal($validated['allows_decimal'] ?? null)
            ->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->appends($request->query());

        return MeasurementUnitResource::collection($units)->additional([
            'status' => 'ok',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMeasurementUnitRequest $request): JsonResponse
    {
        $data = $request->sanitized();
        $authId = (int) $request->user()->usu_cod;

        $data['created_by'] = $authId;
        $data['updated_by'] = $authId;

        $unit = MeasurementUnit::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Unidade cadastrada com sucesso.',
            'result' => new MeasurementUnitResource($unit),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(MeasurementUnit $measurementUnit): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'result' => new MeasurementUnitResource($measurementUnit),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMeasurementUnitRequest $request, MeasurementUnit $measurementUnit): JsonResponse
    {
        $data = $request->sanitized();
        $data['updated_by'] = (int) $request->user()->usu_cod;

        $measurementUnit->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Unidade atualizada com sucesso.',
            'result' => new MeasurementUnitResource($measurementUnit->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MeasurementUnit $measurementUnit): JsonResponse
    {
        $measurementUnit->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Unidade excluida com sucesso.',
        ]);
    }

    public function changeStatus(Request $request, MeasurementUnit $measurementUnit): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'boolean'],
        ]);

        $measurementUnit->update([
            'status' => (bool) $validated['status'],
            'updated_by' => (int) $request->user()->usu_cod,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $measurementUnit->status ? 'Unidade ativada com sucesso.' : 'Unidade inativada com sucesso.',
            'result' => new MeasurementUnitResource($measurementUnit->fresh()),
        ]);
    }
}
