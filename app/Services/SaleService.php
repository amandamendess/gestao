<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function createDraft(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $customer = $this->resolveActiveCustomer((int) $data['customer_id']);

            $sale = Sale::query()->create([
                'number' => 'TMP-' . uniqid(),
                'customer_id' => $customer->id,
                'status' => SaleStatus::Draft,
                'sale_date' => $data['sale_date'],
                'notes' => $data['notes'] ?? null,
                'discount' => $data['discount'] ?? '0.00',
                'surcharge' => $data['surcharge'] ?? '0.00',
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $sale->update([
                'number' => $this->generateSaleNumber($sale),
            ]);

            $this->syncItems($sale, $data['items'] ?? []);
            $totals = $this->recalculateSaleTotals($sale);
            $sale->update([
                'subtotal' => $totals['subtotal'],
                'discount' => $data['discount'] ?? '0.00',
                'surcharge' => $data['surcharge'] ?? '0.00',
                'total' => $totals['total'],
                'amount_paid' => '0.00',
            ]);

            if (! empty($data['payments'])) {
                $this->replacePayments($sale, $data['payments'], $userId);
            }

            $this->refreshFinancialStatus($sale);

            return $sale->fresh(['customer', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function updateDraft(Sale $sale, array $data, int $userId): Sale
    {
        if ($sale->status !== SaleStatus::Draft) {
            throw ValidationException::withMessages([
                'sale' => 'Apenas vendas em rascunho podem ser editadas.',
            ]);
        }

        return DB::transaction(function () use ($sale, $data, $userId) {
            $customer = $this->resolveActiveCustomer((int) $data['customer_id']);

            $sale->update([
                'customer_id' => $customer->id,
                'sale_date' => $data['sale_date'],
                'notes' => $data['notes'] ?? null,
                'discount' => $data['discount'] ?? '0.00',
                'surcharge' => $data['surcharge'] ?? '0.00',
                'updated_by' => $userId,
            ]);

            $this->syncItems($sale, $data['items'] ?? []);

            if (array_key_exists('payments', $data)) {
                $this->replacePayments($sale, $data['payments'] ?? [], $userId);
            }

            $totals = $this->recalculateSaleTotals($sale);

            $sale->update([
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
            ]);

            $this->refreshFinancialStatus($sale);

            return $sale->fresh(['customer', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function confirm(Sale $sale, int $userId): Sale
    {
        if ($sale->status !== SaleStatus::Draft) {
            throw ValidationException::withMessages([
                'sale' => 'Somente vendas em rascunho podem ser confirmadas.',
            ]);
        }

        return DB::transaction(function () use ($sale, $userId) {
            $sale = Sale::query()
                ->with(['customer', 'items.product.measurementUnit', 'payments'])
                ->lockForUpdate()
                ->findOrFail($sale->id);

            $this->resolveActiveCustomer((int) $sale->customer_id);

            if ($sale->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Não é possível confirmar a venda sem itens.',
                ]);
            }

            $totals = $this->recalculateSaleTotals($sale);

            $productIds = $sale->items->pluck('product_id')->unique()->sort()->values();
            ProductStock::query()
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            foreach ($sale->items as $item) {
                $product = Product::query()
                    ->with('measurementUnit:id,allows_decimal')
                    ->where('prod_cod', $item->product_id)
                    ->whereNull('deleted_at')
                    ->first();

                if (! $product || ! (bool) $product->status) {
                    throw ValidationException::withMessages([
                        'items' => 'Não foi possível confirmar a venda. Um dos produtos está inativo ou indisponível.',
                    ]);
                }

                try {
                    $this->stockService->createExit($product, [
                        'quantity' => $item->quantity,
                        'reason' => 'Venda ' . $sale->number,
                        'notes' => null,
                        'source_type' => Sale::class,
                        'source_id' => $sale->id,
                    ], $userId);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'items' => 'Não foi possível confirmar a venda. O produto "' . $item->product_name . '" possui saldo insuficiente.',
                    ]);
                }
            }

            $sale->update([
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
                'confirmed_at' => now(),
                'updated_by' => $userId,
            ]);

            $this->refreshFinancialStatus($sale, true);

            return $sale->fresh(['customer', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function cancel(Sale $sale, string $reason, int $userId): Sale
    {
        if (! in_array($sale->status, [SaleStatus::Confirmed, SaleStatus::PartiallyPaid, SaleStatus::Paid], true)) {
            throw ValidationException::withMessages([
                'sale' => 'Somente vendas confirmadas, parcialmente pagas ou pagas podem ser canceladas.',
            ]);
        }

        return DB::transaction(function () use ($sale, $reason, $userId) {
            $sale = Sale::query()
                ->with(['items.product.measurementUnit', 'payments'])
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($sale->status === SaleStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'sale' => 'A venda já está cancelada.',
                ]);
            }

            $productIds = $sale->items->pluck('product_id')->unique()->sort()->values();
            ProductStock::query()
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            foreach ($sale->items as $item) {
                $product = Product::query()
                    ->with('measurementUnit:id,allows_decimal')
                    ->where('prod_cod', $item->product_id)
                    ->whereNull('deleted_at')
                    ->first();

                if (! $product) {
                    continue;
                }

                $this->stockService->createEntry($product, [
                    'quantity' => $item->quantity,
                    'reason' => 'Cancelamento da venda ' . $sale->number,
                    'notes' => null,
                    'source_type' => Sale::class,
                    'source_id' => $sale->id,
                ], $userId);
            }

            SalePayment::query()
                ->where('sale_id', $sale->id)
                ->where('status', SalePayment::STATUS_PENDING)
                ->update(['status' => SalePayment::STATUS_CANCELLED]);

            $sale->update([
                'status' => SaleStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $sale->fresh(['customer', 'items.product.measurementUnit', 'payments', 'creator', 'updater', 'cancelledBy']);
        });
    }

    public function addPayment(Sale $sale, array $data, int $userId): Sale
    {
        if (! in_array($sale->status, [SaleStatus::Confirmed, SaleStatus::PartiallyPaid], true)) {
            throw ValidationException::withMessages([
                'sale' => 'Só é permitido registrar pagamento para vendas confirmadas ou parcialmente pagas.',
            ]);
        }

        return DB::transaction(function () use ($sale, $data, $userId) {
            $sale = Sale::query()->with('payments')->lockForUpdate()->findOrFail($sale->id);

            $pendingCents = $this->toCents($sale->pendingAmount());
            $amountCents = $this->toCents((string) $data['amount']);

            if ($amountCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'O valor do pagamento deve ser maior que zero.',
                ]);
            }

            if ($amountCents > $pendingCents) {
                throw ValidationException::withMessages([
                    'amount' => 'O valor do pagamento não pode ser maior que o saldo pendente.',
                ]);
            }

            SalePayment::query()->create([
                'sale_id' => $sale->id,
                'payment_method' => $data['payment_method'],
                'amount' => $this->fromCents($amountCents),
                'due_date' => $data['due_date'] ?? null,
                'paid_at' => $data['paid_at'] ?? null,
                'status' => $data['paid_at'] ? SalePayment::STATUS_PAID : SalePayment::STATUS_PENDING,
                'installment_number' => $data['installment_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $sale->update([
                'updated_by' => $userId,
            ]);

            $this->refreshFinancialStatus($sale);

            return $sale->fresh(['customer', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function deleteDraft(Sale $sale): void
    {
        if ($sale->status !== SaleStatus::Draft) {
            throw ValidationException::withMessages([
                'sale' => 'Somente vendas em rascunho podem ser excluídas.',
            ]);
        }

        DB::transaction(function () use ($sale) {
            $sale->items()->delete();
            $sale->payments()->delete();
            $sale->delete();
        });
    }

    private function syncItems(Sale $sale, array $items): void
    {
        $sale->items()->delete();

        if (empty($items)) {
            return;
        }

        $grouped = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if (! $productId) {
                continue;
            }

            if (! isset($grouped[$productId])) {
                $grouped[$productId] = $item;
                continue;
            }

            $currentQuantity = $this->toScaledInt((string) $grouped[$productId]['quantity'], 3);
            $newQuantity = $this->toScaledInt((string) $item['quantity'], 3);
            $merged = $currentQuantity + $newQuantity;
            $grouped[$productId]['quantity'] = $this->fromScaledInt($merged, 3);
        }

        foreach ($grouped as $item) {
            $product = Product::query()
                ->with('measurementUnit:id,name,abbreviation,allows_decimal')
                ->where('prod_cod', (int) $item['product_id'])
                ->whereNull('deleted_at')
                ->first();

            if (! $product || ! (bool) $product->status) {
                throw ValidationException::withMessages([
                    'items' => 'Existe produto inválido ou inativo na venda.',
                ]);
            }

            $quantityRaw = (string) ($item['quantity'] ?? '0');
            $quantityInt = $this->toScaledInt($quantityRaw, 3);

            if ($quantityInt <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'A quantidade dos itens deve ser maior que zero.',
                ]);
            }

            $allowsDecimal = (bool) optional($product->measurementUnit)->allows_decimal;
            if (! $allowsDecimal && $quantityInt % 1000 !== 0) {
                throw ValidationException::withMessages([
                    'items' => 'A unidade de medida do produto permite apenas quantidades inteiras.',
                ]);
            }

            $unitPrice = array_key_exists('unit_price', $item)
                ? (string) $item['unit_price']
                : (string) $product->sale_price;

            $unitPriceCents = $this->toCents($unitPrice);
            if ($unitPriceCents < 0) {
                throw ValidationException::withMessages([
                    'items' => 'O preço unitário não pode ser negativo.',
                ]);
            }

            $subtotalCents = $this->quantityPriceToCents($quantityInt, $unitPriceCents);
            $discountCents = $this->toCents((string) ($item['discount'] ?? '0.00'));

            if ($discountCents < 0) {
                throw ValidationException::withMessages([
                    'items' => 'O desconto do item não pode ser negativo.',
                ]);
            }

            if ($discountCents > $subtotalCents) {
                throw ValidationException::withMessages([
                    'items' => 'O desconto do item não pode ser maior que o subtotal.',
                ]);
            }

            $totalCents = $subtotalCents - $discountCents;

            $sale->items()->create([
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'measurement_unit' => $product->measurementUnit?->abbreviation,
                'quantity' => $this->fromScaledInt($quantityInt, 3),
                'unit_price' => $this->fromCents($unitPriceCents),
                'discount' => $this->fromCents($discountCents),
                'subtotal' => $this->fromCents($subtotalCents),
                'total' => $this->fromCents($totalCents),
            ]);
        }
    }

    private function replacePayments(Sale $sale, array $payments, int $userId): void
    {
        $sale->payments()->delete();

        if (empty($payments)) {
            return;
        }

        $totalCents = $this->toCents((string) $sale->total);
        $sumCents = 0;

        foreach ($payments as $payment) {
            $amountCents = $this->toCents((string) ($payment['amount'] ?? '0.00'));

            if ($amountCents <= 0) {
                throw ValidationException::withMessages([
                    'payments' => 'Todos os pagamentos devem possuir valor maior que zero.',
                ]);
            }

            $sumCents += $amountCents;

            $paidAt = $payment['paid_at'] ?? null;
            $status = $paidAt ? SalePayment::STATUS_PAID : ($payment['status'] ?? SalePayment::STATUS_PENDING);

            $sale->payments()->create([
                'payment_method' => (string) $payment['payment_method'],
                'amount' => $this->fromCents($amountCents),
                'due_date' => $payment['due_date'] ?? null,
                'paid_at' => $paidAt,
                'status' => in_array($status, [SalePayment::STATUS_PENDING, SalePayment::STATUS_PAID, SalePayment::STATUS_CANCELLED], true)
                    ? $status
                    : SalePayment::STATUS_PENDING,
                'installment_number' => Arr::get($payment, 'installment_number'),
                'notes' => Arr::get($payment, 'notes'),
                'created_by' => $userId,
            ]);
        }

        if ($sumCents > $totalCents) {
            throw ValidationException::withMessages([
                'payments' => 'A soma dos pagamentos não pode ultrapassar o total da venda.',
            ]);
        }
    }

    private function recalculateSaleTotals(Sale $sale): array
    {
        $sale->loadMissing('items');

        $subtotalCents = 0;
        $itemsDiscountCents = 0;

        foreach ($sale->items as $item) {
            $subtotalCents += $this->toCents((string) $item->subtotal);
            $itemsDiscountCents += $this->toCents((string) $item->discount);
        }

        $saleDiscountCents = $this->toCents((string) $sale->discount);
        $saleSurchargeCents = $this->toCents((string) $sale->surcharge);

        if ($saleDiscountCents < 0) {
            throw ValidationException::withMessages([
                'discount' => 'O desconto geral não pode ser negativo.',
            ]);
        }

        if ($saleSurchargeCents < 0) {
            throw ValidationException::withMessages([
                'surcharge' => 'O acréscimo não pode ser negativo.',
            ]);
        }

        if ($saleDiscountCents > ($subtotalCents - $itemsDiscountCents)) {
            throw ValidationException::withMessages([
                'discount' => 'O desconto geral não pode ser maior que o valor disponível da venda.',
            ]);
        }

        $totalCents = $subtotalCents - $itemsDiscountCents - $saleDiscountCents + $saleSurchargeCents;

        if ($totalCents < 0) {
            throw ValidationException::withMessages([
                'total' => 'O total da venda não pode ser negativo.',
            ]);
        }

        return [
            'subtotal' => $this->fromCents($subtotalCents),
            'total' => $this->fromCents($totalCents),
        ];
    }

    private function refreshFinancialStatus(Sale $sale, bool $forceConfirmed = false): void
    {
        $sale->load('payments');

        $paidCents = $sale->payments
            ->where('status', SalePayment::STATUS_PAID)
            ->sum(fn (SalePayment $payment) => $this->toCents((string) $payment->amount));

        $totalCents = $this->toCents((string) $sale->total);

        $status = $sale->status;
        if ($forceConfirmed && $paidCents === 0) {
            $status = SaleStatus::Confirmed;
        } elseif ($paidCents <= 0) {
            if ($sale->status !== SaleStatus::Draft && $sale->status !== SaleStatus::Cancelled) {
                $status = SaleStatus::Confirmed;
            }
        } elseif ($paidCents >= $totalCents) {
            $status = SaleStatus::Paid;
        } else {
            $status = SaleStatus::PartiallyPaid;
        }

        $sale->update([
            'amount_paid' => $this->fromCents(min($paidCents, $totalCents)),
            'status' => $status,
        ]);
    }

    private function resolveActiveCustomer(int $customerId): Customer
    {
        $customer = Customer::query()
            ->whereKey($customerId)
            ->whereNull('deleted_at')
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Cliente inválido para venda.',
            ]);
        }

        if (! (bool) $customer->status) {
            throw ValidationException::withMessages([
                'customer_id' => 'Cliente inativo não pode ser usado em novas vendas.',
            ]);
        }

        return $customer;
    }

    private function generateSaleNumber(Sale $sale): string
    {
        $year = now()->year;

        return sprintf('VEN-%d-%06d', $year, $sale->id);
    }

    private function quantityPriceToCents(int $quantityScaled3, int $unitPriceCents): int
    {
        $raw = $quantityScaled3 * $unitPriceCents;

        return intdiv($raw + 500, 1000);
    }

    private function toCents(string $value): int
    {
        return $this->toScaledInt($value, 2);
    }

    private function fromCents(int $cents): string
    {
        return $this->fromScaledInt($cents, 2);
    }

    private function toScaledInt(string $value, int $scale): int
    {
        $normalized = trim(str_replace(' ', '', str_replace('R$', '', $value)));

        if ($normalized === '') {
            return 0;
        }

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (str_contains($normalized, ',')) {
            $normalized = str_replace(',', '.', $normalized);
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '+-');

        if (! preg_match('/^\d+(\.\d+)?$/', $normalized)) {
            return 0;
        }

        [$intPart, $fractionPart] = array_pad(explode('.', $normalized, 2), 2, '');
        $fractionPart = str_pad(substr($fractionPart, 0, $scale), $scale, '0');
        $intValue = ((int) $intPart * (10 ** $scale)) + (int) $fractionPart;

        return $negative ? -$intValue : $intValue;
    }

    private function fromScaledInt(int $value, int $scale): string
    {
        $negative = $value < 0;
        $absolute = abs($value);
        $factor = 10 ** $scale;
        $whole = intdiv($absolute, $factor);
        $fraction = $absolute % $factor;

        $formatted = $whole . '.' . str_pad((string) $fraction, $scale, '0', STR_PAD_LEFT);

        return $negative ? '-' . $formatted : $formatted;
    }
}
