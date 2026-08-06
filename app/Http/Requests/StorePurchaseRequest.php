<?php

namespace App\Http\Requests;

use App\Models\MeasurementUnit;
use App\Models\Product;
use App\Models\PurchasePayment;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where('status', true)),
            ],
            'purchase_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'surcharge' => ['nullable', 'numeric', 'min:0'],
            'freight' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => [
                'required_with:items',
                'integer',
                Rule::exists('products', 'prod_cod')->where(fn ($query) => $query->whereNull('deleted_at')->where('status', true)),
            ],
            'items.*.quantity' => [
                'required_with:items',
                'numeric',
                'gt:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $productId = (int) data_get($this->input(), str_replace('.quantity', '.product_id', $attribute));
                    $unit = $this->measurementUnit($productId);

                    if (! $unit || $unit->allows_decimal) {
                        return;
                    }

                    if (floor((float) $value) !== (float) $value) {
                        $fail('A unidade de medida do produto permite apenas quantidades inteiras.');
                    }
                },
            ],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method' => ['required_with:payments', Rule::in(PurchasePayment::PAYMENT_METHODS)],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'gt:0'],
            'payments.*.due_date' => ['nullable', 'date'],
            'payments.*.paid_at' => ['nullable', 'date'],
            'payments.*.status' => ['nullable', Rule::in([
                PurchasePayment::STATUS_PENDING,
                PurchasePayment::STATUS_PAID,
                PurchasePayment::STATUS_CANCELLED,
            ])],
            'payments.*.installment_number' => ['nullable', 'integer', 'min:1'],
            'payments.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->map(function ($item) {
            return [
                ...$item,
                'quantity' => $this->normalizeDecimal(data_get($item, 'quantity'), 3),
                'unit_cost' => $this->normalizeDecimal(data_get($item, 'unit_cost'), 2),
                'discount' => $this->normalizeDecimal(data_get($item, 'discount'), 2),
            ];
        })->values()->all();

        $payments = collect($this->input('payments', []))->map(function ($payment) {
            return [
                ...$payment,
                'amount' => $this->normalizeDecimal(data_get($payment, 'amount'), 2),
                'notes' => EntityInput::normalizeText((string) data_get($payment, 'notes', '')),
            ];
        })->values()->all();

        $this->merge([
            'purchase_date' => $this->input('purchase_date') ?: now()->toDateString(),
            'discount' => $this->normalizeDecimal($this->input('discount'), 2),
            'surcharge' => $this->normalizeDecimal($this->input('surcharge'), 2),
            'freight' => $this->normalizeDecimal($this->input('freight'), 2),
            'notes' => EntityInput::normalizeText($this->input('notes', '')),
            'items' => $items,
            'payments' => $payments,
        ]);
    }

    public function sanitized(): array
    {
        $data = $this->validated();

        $data['discount'] = $this->normalizeDecimal($data['discount'] ?? 0, 2) ?? '0.00';
        $data['surcharge'] = $this->normalizeDecimal($data['surcharge'] ?? 0, 2) ?? '0.00';
        $data['freight'] = $this->normalizeDecimal($data['freight'] ?? 0, 2) ?? '0.00';
        $data['notes'] = EntityInput::normalizeText($data['notes'] ?? '');

        $data['items'] = collect($data['items'] ?? [])->map(function ($item) {
            return [
                'product_id' => (int) $item['product_id'],
                'quantity' => $this->normalizeDecimal($item['quantity'], 3),
                'unit_cost' => $this->normalizeDecimal($item['unit_cost'] ?? null, 2),
                'discount' => $this->normalizeDecimal($item['discount'] ?? 0, 2) ?? '0.00',
            ];
        })->values()->all();

        $data['payments'] = collect($data['payments'] ?? [])->map(function ($payment) {
            return [
                'payment_method' => (string) $payment['payment_method'],
                'amount' => $this->normalizeDecimal($payment['amount'] ?? 0, 2),
                'due_date' => $payment['due_date'] ?? null,
                'paid_at' => $payment['paid_at'] ?? null,
                'status' => $payment['status'] ?? null,
                'installment_number' => $payment['installment_number'] ?? null,
                'notes' => EntityInput::normalizeText($payment['notes'] ?? ''),
            ];
        })->values()->all();

        return EntityInput::emptyStringsToNull($data);
    }

    private function measurementUnit(int $productId): ?MeasurementUnit
    {
        if (! $productId) {
            return null;
        }

        $measurementUnitId = (int) Product::query()
            ->where('prod_cod', $productId)
            ->value('measurement_unit_id');

        if (! $measurementUnitId) {
            return null;
        }

        return MeasurementUnit::query()->find($measurementUnitId);
    }

    private function normalizeDecimal(mixed $value, int $scale): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = str_replace(['R$', ' '], '', (string) $value);

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (str_contains($normalized, ',')) {
            $normalized = str_replace(',', '.', $normalized);
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return number_format((float) $normalized, $scale, '.', '');
    }
}
