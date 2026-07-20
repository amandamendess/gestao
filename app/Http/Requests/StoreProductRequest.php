<?php

namespace App\Http\Requests;

use App\Models\MeasurementUnit;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode' => ['nullable', 'regex:/^\d{8,14}$/', 'unique:products,barcode'],
            'product_category_id' => [
                'required',
                'integer',
                Rule::exists('product_categories', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where('status', true)),
            ],
            'measurement_unit_id' => [
                'required',
                'integer',
                Rule::exists('measurement_units', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where('status', true)),
            ],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'minimum_stock' => [
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $unitId = (int) $this->input('measurement_unit_id');
                    $unit = MeasurementUnit::query()->find($unitId);

                    if (! $unit || $unit->allows_decimal) {
                        return;
                    }

                    if (floor((float) $value) !== (float) $value) {
                        $fail('O estoque mínimo deve ser inteiro para a unidade de medida selecionada.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function sanitized(): array
    {
        $data = $this->validated();
        $data['name'] = EntityInput::normalizeText($data['name'] ?? '');
        $data['description'] = EntityInput::normalizeText($data['description'] ?? '');
        $data['sku'] = strtoupper(preg_replace('/\s+/', '', EntityInput::normalizeText($data['sku'] ?? '')) ?? '');
        $data['barcode'] = EntityInput::digits($data['barcode'] ?? '');
        $data['cost_price'] = $this->normalizeDecimal($data['cost_price'] ?? 0, 2) ?? '0.00';
        $data['sale_price'] = $this->normalizeDecimal($data['sale_price'] ?? 0, 2) ?? '0.00';
        $data['minimum_stock'] = $this->normalizeDecimal($data['minimum_stock'] ?? 0, 3) ?? '0.000';
        $data['notes'] = EntityInput::normalizeText($data['notes'] ?? '');
        $data['status'] = (bool) ($data['status'] ?? true);

        return EntityInput::emptyStringsToNull($data);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => EntityInput::normalizeText($this->input('name', '')),
            'description' => EntityInput::normalizeText($this->input('description', '')),
            'sku' => strtoupper(preg_replace('/\s+/', '', EntityInput::normalizeText($this->input('sku', ''))) ?? ''),
            'barcode' => EntityInput::digits($this->input('barcode', '')),
            'cost_price' => $this->normalizeDecimal($this->input('cost_price'), 2),
            'sale_price' => $this->normalizeDecimal($this->input('sale_price'), 2),
            'minimum_stock' => $this->normalizeDecimal($this->input('minimum_stock'), 3),
            'notes' => EntityInput::normalizeText($this->input('notes', '')),
        ]);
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

    public function messages(): array
    {
        return [
            'barcode.regex' => 'O código de barras deve conter entre 8 e 14 dígitos numéricos.',
        ];
    }
}
