<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSalePaymentRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;

class SalePaymentController extends Controller
{
    public function __construct(private readonly SaleService $saleService)
    {
    }

    public function store(StoreSalePaymentRequest $request, Sale $sale): JsonResponse
    {
        $updated = $this->saleService->addPayment($sale, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Pagamento registrado com sucesso.',
            'result' => new SaleResource($updated),
        ], 201);
    }
}
