<?php

namespace App\Services;

use App\Enums\PurchasePaymentStatus;
use App\Enums\PurchaseStatus;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function createDraft(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = $this->resolveActiveSupplier((int) $data['supplier_id']);

            $purchase = Purchase::query()->create([
                'number' => 'TMP-' . uniqid(),
                'supplier_id' => $supplier->id,
                'status' => PurchaseStatus::Draft,
                'payment_status' => PurchasePaymentStatus::Pending,
                'purchase_date' => $data['purchase_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'discount' => $data['discount'] ?? '0.00',
                'surcharge' => $data['surcharge'] ?? '0.00',
                'freight' => $data['freight'] ?? '0.00',
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $purchase->update([
                'number' => $this->generatePurchaseNumber($purchase),
            ]);

            $this->syncItems($purchase, $data['items'] ?? []);

            $totals = $this->recalculateTotals($purchase);
            $purchase->update([
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
                'amount_paid' => '0.00',
            ]);

            if (! empty($data['payments'])) {
                $this->replacePayments($purchase, $data['payments'], $userId);
            }

            $this->refreshPaymentStatus($purchase);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function updateDraft(Purchase $purchase, array $data, int $userId): Purchase
    {
        if ($purchase->status !== PurchaseStatus::Draft) {
            throw ValidationException::withMessages([
                'purchase' => 'Apenas compras em rascunho podem ser editadas.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $data, $userId) {
            $supplier = $this->resolveActiveSupplier((int) $data['supplier_id']);

            $purchase->update([
                'supplier_id' => $supplier->id,
                'purchase_date' => $data['purchase_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'discount' => $data['discount'] ?? '0.00',
                'surcharge' => $data['surcharge'] ?? '0.00',
                'freight' => $data['freight'] ?? '0.00',
                'updated_by' => $userId,
            ]);

            $this->syncItems($purchase, $data['items'] ?? []);

            $totals = $this->recalculateTotals($purchase);
            $purchase->update([
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
            ]);

            if (array_key_exists('payments', $data)) {
                $this->replacePayments($purchase, $data['payments'] ?? [], $userId);
            }

            $this->refreshPaymentStatus($purchase);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function confirm(Purchase $purchase, int $userId): Purchase
    {
        if ($purchase->status !== PurchaseStatus::Draft) {
            throw ValidationException::withMessages([
                'purchase' => 'Somente compras em rascunho podem ser confirmadas.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $userId) {
            $purchase = Purchase::query()
                ->with(['supplier', 'items.product.measurementUnit', 'payments'])
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            $this->resolveActiveSupplier((int) $purchase->supplier_id);

            if ($purchase->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Não é possível confirmar a compra sem itens.',
                ]);
            }

            $totals = $this->recalculateTotals($purchase);

            $purchase->update([
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
                'status' => PurchaseStatus::Ordered,
                'confirmed_at' => now(),
                'updated_by' => $userId,
            ]);

            $this->refreshPaymentStatus($purchase);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function receive(Purchase $purchase, array $data, int $userId): Purchase
    {
        if (! in_array($purchase->status, [PurchaseStatus::Ordered, PurchaseStatus::PartiallyReceived], true)) {
            throw ValidationException::withMessages([
                'purchase' => 'Somente compras com pedido realizado ou recebidas parcialmente podem registrar recebimento.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $data, $userId) {
            $purchase = Purchase::query()
                ->with(['items.product.measurementUnit'])
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            if ($purchase->status === PurchaseStatus::Received) {
                throw ValidationException::withMessages([
                    'purchase' => 'Esta compra já foi recebida.',
                ]);
            }

            $requested = collect($data['items'] ?? [])->keyBy('purchase_item_id');
            $productIds = $purchase->items->pluck('product_id')->unique()->sort()->values();

            ProductStock::query()
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            $receivedSomething = false;

            foreach ($purchase->items as $item) {
                $product = Product::query()
                    ->with('measurementUnit:id,allows_decimal')
                    ->where('prod_cod', $item->product_id)
                    ->whereNull('deleted_at')
                    ->first();

                if (! $product || ! (bool) $product->status) {
                    throw ValidationException::withMessages([
                        'items' => 'Não foi possível receber a compra. Um dos produtos está inativo ou indisponível.',
                    ]);
                }

                $pendingScaled = $this->toScaledInt((string) $item->quantity, 3) - $this->toScaledInt((string) $item->received_quantity, 3);
                if ($pendingScaled <= 0) {
                    continue;
                }

                $requestItem = $requested->get($item->id);
                $receiveScaled = $requestItem
                    ? $this->toScaledInt((string) ($requestItem['receive_quantity'] ?? '0'), 3)
                    : $pendingScaled;

                if ($receiveScaled <= 0) {
                    continue;
                }

                if ($receiveScaled > $pendingScaled) {
                    throw ValidationException::withMessages([
                        'items' => 'A quantidade recebida não pode ser maior que a quantidade pendente.',
                    ]);
                }

                $allowsDecimal = (bool) optional($product->measurementUnit)->allows_decimal;
                if (! $allowsDecimal && $receiveScaled % 1000 !== 0) {
                    throw ValidationException::withMessages([
                        'items' => 'A unidade de medida do produto permite apenas quantidades inteiras.',
                    ]);
                }

                $receivedSomething = true;

                $receiveQuantity = $this->fromScaledInt($receiveScaled, 3);

                $this->stockService->createEntry($product, [
                    'quantity' => $receiveQuantity,
                    'unit_cost' => $item->unit_cost,
                    'reason' => 'Recebimento da compra ' . $purchase->number,
                    'notes' => null,
                    'source_type' => Purchase::class,
                    'source_id' => $purchase->id,
                ], $userId);

                $newReceivedScaled = $this->toScaledInt((string) $item->received_quantity, 3) + $receiveScaled;

                $item->update([
                    'received_quantity' => $this->fromScaledInt($newReceivedScaled, 3),
                ]);

                if (($data['update_product_cost'] ?? false) && $this->toCents((string) $item->unit_cost) >= 0) {
                    $product->update([
                        'cost_price' => $item->unit_cost,
                    ]);
                }
            }

            if (! $receivedSomething) {
                throw ValidationException::withMessages([
                    'items' => 'Informe ao menos uma quantidade pendente para recebimento.',
                ]);
            }

            $purchase->refresh()->load('items');

            $allReceived = $purchase->items->every(function ($item) {
                return $this->toScaledInt((string) $item->received_quantity, 3) >= $this->toScaledInt((string) $item->quantity, 3);
            });

            $purchase->update([
                'status' => $allReceived ? PurchaseStatus::Received : PurchaseStatus::PartiallyReceived,
                'received_at' => $allReceived ? now() : $purchase->received_at,
                'received_by' => $userId,
                'updated_by' => $userId,
            ]);

            $this->refreshPaymentStatus($purchase);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater', 'receivedBy']);
        });
    }

    public function cancel(Purchase $purchase, string $reason, int $userId): Purchase
    {
        if ($purchase->status === PurchaseStatus::Received || $purchase->status === PurchaseStatus::PartiallyReceived) {
            throw ValidationException::withMessages([
                'purchase' => 'Esta compra já foi recebida e não pode ser cancelada diretamente. Registre uma devolução ao fornecedor para reverter o estoque.',
            ]);
        }

        if (! in_array($purchase->status, [PurchaseStatus::Draft, PurchaseStatus::Ordered], true)) {
            throw ValidationException::withMessages([
                'purchase' => 'A compra informada não pode ser cancelada.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $reason, $userId) {
            $purchase = Purchase::query()->with('payments')->lockForUpdate()->findOrFail($purchase->id);

            PurchasePayment::query()
                ->where('purchase_id', $purchase->id)
                ->where('status', PurchasePayment::STATUS_PENDING)
                ->update(['status' => PurchasePayment::STATUS_CANCELLED]);

            $purchase->update([
                'status' => PurchaseStatus::Cancelled,
                'payment_status' => PurchasePaymentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater', 'cancelledBy']);
        });
    }

    public function addPayment(Purchase $purchase, array $data, int $userId): Purchase
    {
        if (in_array($purchase->status, [PurchaseStatus::Draft, PurchaseStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'purchase' => 'Só é permitido registrar pagamento para compras confirmadas, recebidas parcialmente ou recebidas.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $data, $userId) {
            $purchase = Purchase::query()->with('payments')->lockForUpdate()->findOrFail($purchase->id);

            $pendingCents = $this->toCents($purchase->pendingAmount());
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

            PurchasePayment::query()->create([
                'purchase_id' => $purchase->id,
                'payment_method' => $data['payment_method'],
                'amount' => $this->fromCents($amountCents),
                'due_date' => $data['due_date'] ?? null,
                'paid_at' => $data['paid_at'] ?? null,
                'status' => $data['paid_at'] ? PurchasePayment::STATUS_PAID : PurchasePayment::STATUS_PENDING,
                'installment_number' => $data['installment_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $purchase->update([
                'updated_by' => $userId,
            ]);

            $this->refreshPaymentStatus($purchase);

            return $purchase->fresh(['supplier', 'items.product.measurementUnit', 'payments', 'creator', 'updater']);
        });
    }

    public function deleteDraft(Purchase $purchase): void
    {
        if ($purchase->status !== PurchaseStatus::Draft) {
            throw ValidationException::withMessages([
                'purchase' => 'Somente compras em rascunho podem ser excluídas.',
            ]);
        }

        DB::transaction(function () use ($purchase) {
            $purchase->items()->delete();
            $purchase->payments()->delete();
            $purchase->delete();
        });
    }

    private function syncItems(Purchase $purchase, array $items): void
    {
        $purchase->items()->delete();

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
            $grouped[$productId]['quantity'] = $this->fromScaledInt($currentQuantity + $newQuantity, 3);
        }

        foreach ($grouped as $item) {
            $product = Product::query()
                ->with('measurementUnit:id,name,abbreviation,allows_decimal')
                ->where('prod_cod', (int) $item['product_id'])
                ->whereNull('deleted_at')
                ->first();

            if (! $product || ! (bool) $product->status) {
                throw ValidationException::withMessages([
                    'items' => 'Existe produto inválido ou inativo na compra.',
                ]);
            }

            $quantityInt = $this->toScaledInt((string) ($item['quantity'] ?? '0'), 3);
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

            $unitCost = array_key_exists('unit_cost', $item)
                ? (string) $item['unit_cost']
                : (string) $product->cost_price;

            $unitCostCents = $this->toCents($unitCost);
            if ($unitCostCents < 0) {
                throw ValidationException::withMessages([
                    'items' => 'O preço de custo unitário não pode ser negativo.',
                ]);
            }

            $subtotalCents = $this->quantityPriceToCents($quantityInt, $unitCostCents);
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

            $purchase->items()->create([
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'measurement_unit' => $product->measurementUnit?->abbreviation,
                'quantity' => $this->fromScaledInt($quantityInt, 3),
                'received_quantity' => '0.000',
                'unit_cost' => $this->fromCents($unitCostCents),
                'discount' => $this->fromCents($discountCents),
                'subtotal' => $this->fromCents($subtotalCents),
                'total' => $this->fromCents($totalCents),
            ]);
        }
    }

    private function replacePayments(Purchase $purchase, array $payments, int $userId): void
    {
        $purchase->payments()->delete();

        if (empty($payments)) {
            return;
        }

        $totalCents = $this->toCents((string) $purchase->total);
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
            $status = $paidAt ? PurchasePayment::STATUS_PAID : ($payment['status'] ?? PurchasePayment::STATUS_PENDING);

            $purchase->payments()->create([
                'payment_method' => (string) $payment['payment_method'],
                'amount' => $this->fromCents($amountCents),
                'due_date' => $payment['due_date'] ?? null,
                'paid_at' => $paidAt,
                'status' => in_array($status, [PurchasePayment::STATUS_PENDING, PurchasePayment::STATUS_PAID, PurchasePayment::STATUS_CANCELLED], true)
                    ? $status
                    : PurchasePayment::STATUS_PENDING,
                'installment_number' => Arr::get($payment, 'installment_number'),
                'notes' => Arr::get($payment, 'notes'),
                'created_by' => $userId,
            ]);
        }

        if ($sumCents > $totalCents) {
            throw ValidationException::withMessages([
                'payments' => 'A soma dos pagamentos não pode ultrapassar o total da compra.',
            ]);
        }
    }

    private function recalculateTotals(Purchase $purchase): array
    {
        $purchase->loadMissing('items');

        $subtotalCents = 0;
        $itemsDiscountCents = 0;

        foreach ($purchase->items as $item) {
            $subtotalCents += $this->toCents((string) $item->subtotal);
            $itemsDiscountCents += $this->toCents((string) $item->discount);
        }

        $discountCents = $this->toCents((string) $purchase->discount);
        $surchargeCents = $this->toCents((string) $purchase->surcharge);
        $freightCents = $this->toCents((string) $purchase->freight);

        if ($discountCents < 0) {
            throw ValidationException::withMessages([
                'discount' => 'O desconto geral não pode ser negativo.',
            ]);
        }

        if ($surchargeCents < 0) {
            throw ValidationException::withMessages([
                'surcharge' => 'O acréscimo não pode ser negativo.',
            ]);
        }

        if ($freightCents < 0) {
            throw ValidationException::withMessages([
                'freight' => 'O frete não pode ser negativo.',
            ]);
        }

        if ($discountCents > ($subtotalCents - $itemsDiscountCents)) {
            throw ValidationException::withMessages([
                'discount' => 'O desconto geral não pode ser maior que o valor disponível da compra.',
            ]);
        }

        $totalCents = $subtotalCents - $itemsDiscountCents - $discountCents + $surchargeCents + $freightCents;

        if ($totalCents < 0) {
            throw ValidationException::withMessages([
                'total' => 'O total da compra não pode ser negativo.',
            ]);
        }

        return [
            'subtotal' => $this->fromCents($subtotalCents),
            'total' => $this->fromCents($totalCents),
        ];
    }

    private function refreshPaymentStatus(Purchase $purchase): void
    {
        $purchase->load('payments');

        $paidCents = $purchase->payments
            ->where('status', PurchasePayment::STATUS_PAID)
            ->sum(fn (PurchasePayment $payment) => $this->toCents((string) $payment->amount));

        $totalCents = $this->toCents((string) $purchase->total);

        if ($purchase->status === PurchaseStatus::Cancelled) {
            $purchase->update([
                'amount_paid' => $this->fromCents(min($paidCents, $totalCents)),
                'payment_status' => PurchasePaymentStatus::Cancelled,
            ]);

            return;
        }

        if ($paidCents <= 0) {
            $status = PurchasePaymentStatus::Pending;
        } elseif ($paidCents >= $totalCents) {
            $status = PurchasePaymentStatus::Paid;
        } else {
            $status = PurchasePaymentStatus::PartiallyPaid;
        }

        $purchase->update([
            'amount_paid' => $this->fromCents(min($paidCents, $totalCents)),
            'payment_status' => $status,
        ]);
    }

    private function resolveActiveSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()
            ->whereKey($supplierId)
            ->whereNull('deleted_at')
            ->first();

        if (! $supplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Fornecedor inválido para compra.',
            ]);
        }

        if (! (bool) $supplier->status) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Fornecedor inativo não pode ser usado em novas compras.',
            ]);
        }

        return $supplier;
    }

    private function generatePurchaseNumber(Purchase $purchase): string
    {
        $year = now()->year;

        return sprintf('COM-%d-%06d', $year, $purchase->id);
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
