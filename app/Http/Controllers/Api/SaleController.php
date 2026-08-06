<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelSaleRequest;
use App\Http\Requests\ConfirmSaleRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $saleService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'status' => ['nullable', 'in:draft,confirmed,partially_paid,paid,cancelled'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'min_total' => ['nullable', 'numeric', 'min:0'],
            'max_total' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(SalePayment::PAYMENT_METHODS)],
            'sort_by' => ['nullable', 'in:sale_date,number,total,status,created_at,updated_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $sortBy = $validated['sort_by'] ?? 'sale_date';
        $sortDir = $validated['sort_dir'] ?? 'desc';
        $perPage = (int) ($validated['per_page'] ?? 15);
        $search = $validated['search'] ?? null;

        $sales = Sale::query()
            ->with([
                'customer:id,name,document,status',
                'creator:usu_cod,usu_name',
            ])
            ->withCount('items')
            ->when($search, function ($builder, $value) {
                $builder->where(function ($query) use ($value) {
                    $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                    $query->where('number', 'like', '%' . $value . '%')
                        ->orWhereHas('customer', function ($customerQuery) use ($value, $digits) {
                            $customerQuery->where('name', 'like', '%' . $value . '%')
                                ->orWhere('document', 'like', '%' . $digits . '%');
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($value) {
                            $itemQuery->where('product_name', 'like', '%' . $value . '%')
                                ->orWhere('product_sku', 'like', '%' . strtoupper($value) . '%');
                        });
                });
            })
            ->when(($validated['customer_id'] ?? null), fn ($builder, $customerId) => $builder->where('customer_id', (int) $customerId))
            ->when(($validated['status'] ?? null), fn ($builder, $status) => $builder->where('status', $status))
            ->when(($validated['date_from'] ?? null), fn ($builder, $dateFrom) => $builder->whereDate('sale_date', '>=', $dateFrom))
            ->when(($validated['date_to'] ?? null), fn ($builder, $dateTo) => $builder->whereDate('sale_date', '<=', $dateTo))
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
            'data' => SaleResource::collection($sales->getCollection())->resolve(),
            'meta' => [
                'current_page' => $sales->currentPage(),
                'last_page' => $sales->lastPage(),
                'from' => $sales->firstItem(),
                'to' => $sales->lastItem(),
                'total' => $sales->total(),
                'per_page' => $sales->perPage(),
            ],
        ]);
    }

    public function store(StoreSaleRequest $request): JsonResponse
    {
        $sale = $this->saleService->createDraft($request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Venda salva como rascunho.',
            'result' => new SaleResource($sale),
        ], 201);
    }

    public function show(Sale $sale): JsonResponse
    {
        $sale->load([
            'customer:id,name,document,status',
            'items.product:prod_cod,name,sku,measurement_unit_id,status',
            'items.product.measurementUnit:id,name,abbreviation,allows_decimal',
            'payments.creator:usu_cod,usu_name',
            'creator:usu_cod,usu_name',
            'updater:usu_cod,usu_name',
            'cancelledBy:usu_cod,usu_name',
        ]);

        return response()->json([
            'status' => 'ok',
            'result' => new SaleResource($sale),
        ]);
    }

    public function update(UpdateSaleRequest $request, Sale $sale): JsonResponse
    {
        $updated = $this->saleService->updateDraft($sale, $request->sanitized(), (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Venda em rascunho atualizada com sucesso.',
            'result' => new SaleResource($updated),
        ]);
    }

    public function destroy(Sale $sale): JsonResponse
    {
        $this->saleService->deleteDraft($sale);

        return response()->json([
            'status' => 'ok',
            'message' => 'Rascunho de venda excluído com sucesso.',
        ]);
    }

    public function confirm(ConfirmSaleRequest $request, Sale $sale): JsonResponse
    {
        $confirmed = $this->saleService->confirm($sale, (int) $request->user()->usu_cod);

        return response()->json([
            'status' => 'ok',
            'message' => 'Venda confirmada com sucesso.',
            'result' => new SaleResource($confirmed),
        ]);
    }

    public function cancel(CancelSaleRequest $request, Sale $sale): JsonResponse
    {
        $cancelled = $this->saleService->cancel($sale, $request->sanitized()['reason'], (int) $request->user()->usu_cod);

        $hasPaidPayments = $cancelled->payments->contains(fn ($payment) => $payment->status === SalePayment::STATUS_PAID);

        return response()->json([
            'status' => 'ok',
            'message' => 'Venda cancelada com sucesso.',
            'warning' => $hasPaidPayments
                ? 'A venda possui pagamentos registrados. O cancelamento devolverá os produtos ao estoque, mas o reembolso deverá ser tratado manualmente.'
                : null,
            'result' => new SaleResource($cancelled),
        ]);
    }

    public function customerOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $search = $validated['search'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 15);

        $customers = Customer::query()
            ->select('id', 'name', 'document', 'email', 'status')
            ->whereNull('deleted_at')
            ->where('status', true)
            ->when($search, function ($builder, $value) {
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                $builder->where(function ($query) use ($value, $digits) {
                    $query->where('name', 'like', '%' . $value . '%')
                        ->orWhere('document', 'like', '%' . $digits . '%')
                        ->orWhere('email', 'like', '%' . $value . '%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->appends($request->query());

        $data = $customers->getCollection()->map(function (Customer $customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'document' => $customer->document,
                'email' => $customer->email,
                'label' => trim($customer->name . ' — ' . ($customer->document ?: 'Não informado')),
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'from' => $customers->firstItem(),
                'to' => $customers->lastItem(),
                'total' => $customers->total(),
                'per_page' => $customers->perPage(),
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
            ->select('prod_cod', 'name', 'sku', 'barcode', 'sale_price', 'measurement_unit_id', 'status')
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
            $label = sprintf(
                '%s — %s — %s %s — R$ %s',
                $product->name,
                $product->sku,
                $stock,
                $unit?->abbreviation ?? '',
                number_format((float) $product->sale_price, 2, ',', '.')
            );

            return [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'sale_price' => $product->sale_price,
                'stock' => $stock,
                'measurement_unit' => $unit ? [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'abbreviation' => $unit->abbreviation,
                    'allows_decimal' => (bool) $unit->allows_decimal,
                ] : null,
                'label' => trim($label),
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
