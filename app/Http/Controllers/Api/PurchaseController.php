<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelPurchaseRequest;
use App\Http\Requests\ConfirmPurchaseRequest;
use App\Http\Requests\ReceivePurchaseRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchaseService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'status' => ['nullable', 'in:draft,ordered,partially_received,received,cancelled'],
            'payment_status' => ['nullable', 'in:pending,partially_paid,paid,cancelled'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'delivery_from' => ['nullable', 'date'],
            'delivery_to' => ['nullable', 'date'],
            'min_total' => ['nullable', 'numeric', 'min:0'],
            'max_total' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(PurchasePayment::PAYMENT_METHODS)],
            'sort_by' => ['nullable', 'in:purchase_date,number,total,status,payment_status,expected_delivery_date,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = $validated['search'] ?? null;
        $sortBy = $validated['sort_by'] ?? 'purchase_date';
        $sortDir = $validated['sort_dir'] ?? 'desc';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $purchases = Purchase::query()
            ->with([
                'supplier:id,name,trade_name,document,status',
                'creator:usu_cod,usu_name',
            ])
            ->withCount('items')
            ->when($search, function ($builder, $value) {
                $builder->where(function ($query) use ($value) {
                    $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                    $query->where('number', 'like', '%' . $value . '%')
                        ->orWhereHas('supplier', function ($supplierQuery) use ($value, $digits) {
                            $supplierQuery->where('name', 'like', '%' . $value . '%')
                                ->orWhere('trade_name', 'like', '%' . $value . '%')
                                ->orWhere('document', 'like', '%' . $digits . '%');
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($value) {
                            $itemQuery->where('product_name', 'like', '%' . $value . '%')
                                ->orWhere('product_sku', 'like', '%' . strtoupper($value) . '%');
                        });
                });
            })
            ->when(($validated['supplier_id'] ?? null), fn ($builder, $supplierId) => $builder->where('supplier_id', (int) $supplierId))
            ->when(($validated['status'] ?? null), fn ($builder, $status) => $builder->where('status', $status))
            ->when(($validated['payment_status'] ?? null), fn ($builder, $status) => $builder->where('payment_status', $status))
            ->when(($validated['date_from'] ?? null), fn ($builder, $dateFrom) => $builder->whereDate('purchase_date', '>=', $dateFrom))
            ->when(($validated['date_to'] ?? null), fn ($builder, $dateTo) => $builder->whereDate('purchase_date', '<=', $dateTo))
            ->when(($validated['delivery_from'] ?? null), fn ($builder, $dateFrom) => $builder->whereDate('expected_delivery_date', '>=', $dateFrom))
            ->when(($validated['delivery_to'] ?? null), fn ($builder, $dateTo) => $builder->whereDate('expected_delivery_date', '<=', $dateTo))
            ->when(($validated['min_total'] ?? null) !== null, fn ($builder) => $builder->where('total', '>=', $validated['min_total']))
            ->when(($validated['max_total'] ?? null) !== null, fn ($builder) => $builder->where('total', '<=', $validated['max_total']))
            ->when(($validated['payment_method'] ?? null), function ($builder, $paymentMethod) {
                $builder->whereHas('payments', fn ($paymentQuery) => $paymentQuery->where('payment_method', $paymentMethod));
            })
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json([
            'status' => 'ok',
            'data' => PurchaseResource::collection($purchases->getCollection())->resolve(),
            'meta' => [
                'current_page' => $purchases->currentPage(),
                'last_page' => $purchases->lastPage(),
                'from' => $purchases->firstItem(),
                'to' => $purchases->lastItem(),
                'total' => $purchases->total(),
                'per_page' => $purchases->perPage(),
            ],
        ]);
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $purchase = $this->purchaseService->createDraft($request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Compra salva como rascunho.',
            'result' => new PurchaseResource($purchase),
        ], 201);
    }

    public function show(Purchase $purchase): JsonResponse
    {
        $purchase->load([
            'supplier:id,name,trade_name,document,status',
            'items.product:prod_cod,name,sku,measurement_unit_id,status',
            'items.product.measurementUnit:id,name,abbreviation,allows_decimal',
            'payments.creator:usu_cod,usu_name',
            'creator:usu_cod,usu_name',
            'updater:usu_cod,usu_name',
            'receivedBy:usu_cod,usu_name',
            'cancelledBy:usu_cod,usu_name',
        ]);

        return response()->json([
            'status' => 'ok',
            'result' => new PurchaseResource($purchase),
        ]);
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase): JsonResponse
    {
        $updated = $this->purchaseService->updateDraft($purchase, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Compra em rascunho atualizada com sucesso.',
            'result' => new PurchaseResource($updated),
        ]);
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        $this->purchaseService->deleteDraft($purchase);

        return response()->json([
            'status' => 'ok',
            'message' => 'Rascunho de compra excluído com sucesso.',
        ]);
    }

    public function confirm(ConfirmPurchaseRequest $request, Purchase $purchase): JsonResponse
    {
        $confirmed = $this->purchaseService->confirm($purchase, (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Pedido de compra confirmado com sucesso.',
            'result' => new PurchaseResource($confirmed),
        ]);
    }

    public function receive(ReceivePurchaseRequest $request, Purchase $purchase): JsonResponse
    {
        $received = $this->purchaseService->receive($purchase, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Compra recebida e estoque atualizado com sucesso.',
            'result' => new PurchaseResource($received),
        ]);
    }

    public function cancel(CancelPurchaseRequest $request, Purchase $purchase): JsonResponse
    {
        $cancelled = $this->purchaseService->cancel($purchase, $request->sanitized()['reason'], (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Compra cancelada com sucesso.',
            'result' => new PurchaseResource($cancelled),
        ]);
    }

    public function supplierOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $search = $validated['search'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 15);

        $suppliers = Supplier::query()
            ->select('id', 'name', 'trade_name', 'document', 'email', 'contact_name', 'status')
            ->whereNull('deleted_at')
            ->where('status', true)
            ->when($search, function ($builder, $value) {
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                $builder->where(function ($query) use ($value, $digits) {
                    $query->where('name', 'like', '%' . $value . '%')
                        ->orWhere('trade_name', 'like', '%' . $value . '%')
                        ->orWhere('document', 'like', '%' . $digits . '%')
                        ->orWhere('email', 'like', '%' . $value . '%')
                        ->orWhere('contact_name', 'like', '%' . $value . '%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->appends($request->query());

        $data = $suppliers->getCollection()->map(function (Supplier $supplier) {
            return [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'trade_name' => $supplier->trade_name,
                'document' => $supplier->document,
                'label' => trim(($supplier->trade_name ?: $supplier->name) . ' — ' . ($supplier->document ?: 'Não informado')),
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'from' => $suppliers->firstItem(),
                'to' => $suppliers->lastItem(),
                'total' => $suppliers->total(),
                'per_page' => $suppliers->perPage(),
            ],
        ]);
    }

    public function productOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $search = $validated['search'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 15);

        $products = Product::query()
            ->select('prod_cod', 'name', 'sku', 'barcode', 'cost_price', 'measurement_unit_id', 'status')
            ->with([
                'measurementUnit:id,name,abbreviation,allows_decimal,status',
                'stock:id,product_id,quantity',
            ])
            ->whereNull('deleted_at')
            ->where('status', true)
            ->when($search, function ($builder, $value) {
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                $builder->where(function ($query) use ($value, $digits) {
                    $query->where('name', 'like', '%' . $value . '%')
                        ->orWhere('sku', 'like', '%' . strtoupper($value) . '%')
                        ->orWhere('barcode', 'like', '%' . $digits . '%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->appends($request->query());

        $data = $products->getCollection()->map(function (Product $product) {
            $unit = $product->measurementUnit;
            $stock = (string) ($product->stock?->quantity ?? '0.000');

            return [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'cost_price' => $product->cost_price,
                'stock' => $stock,
                'measurement_unit' => $unit ? [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'abbreviation' => $unit->abbreviation,
                    'allows_decimal' => (bool) $unit->allows_decimal,
                ] : null,
                'label' => trim(sprintf(
                    '%s — %s — %s %s — custo atual R$ %s',
                    $product->name,
                    $product->sku,
                    $stock,
                    $unit?->abbreviation ?? '',
                    number_format((float) $product->cost_price, 2, ',', '.')
                )),
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
                'total' => $products->total(),
                'per_page' => $products->perPage(),
            ],
        ]);
    }
}
