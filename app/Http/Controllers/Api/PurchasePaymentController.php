<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchasePaymentRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;

class PurchasePaymentController extends Controller
{
    public function __construct(private readonly PurchaseService $purchaseService)
    {
    }

    public function store(StorePurchasePaymentRequest $request, Purchase $purchase): JsonResponse
    {
        $updated = $this->purchaseService->addPayment($purchase, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Pagamento da compra registrado com sucesso.',
            'result' => new PurchaseResource($updated),
        ], 201);
    }
}
