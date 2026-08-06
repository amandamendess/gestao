<?php

namespace App\Http\Requests;

use App\Models\MeasurementUnit;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'prod_cod')->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'new_stock' => [
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $unit = $this->measurementUnit();

                    if (! $unit || $unit->allows_decimal) {
                        return;
                    }

                    if (floor((float) $value) !== (float) $value) {
                        $fail('A unidade de medida do produto permite apenas quantidades inteiras.');
                    }
                },
            ],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'new_stock' => $this->normalizeDecimal($this->input('new_stock'), 3),
            'reason' => EntityInput::normalizeText($this->input('reason', '')),
            'notes' => EntityInput::normalizeText($this->input('notes', '')),
        ]);
    }

    public function sanitized(): array
    {
        $data = $this->validated();
        $data['new_stock'] = $this->normalizeDecimal($data['new_stock'] ?? 0, 3);
        $data['reason'] = EntityInput::normalizeText($data['reason'] ?? '');
        $data['notes'] = EntityInput::normalizeText($data['notes'] ?? '');

        return EntityInput::emptyStringsToNull($data);
    }

    private function measurementUnit(): ?MeasurementUnit
    {
        $productId = (int) $this->input('product_id');

        if (! $productId) {
            return null;
        }

        $measurementUnitId = (int) \App\Models\Product::query()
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
