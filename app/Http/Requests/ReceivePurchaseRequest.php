<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceivePurchaseRequest extends FormRequest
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
            'update_product_cost' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.purchase_item_id' => ['required_with:items', 'integer', Rule::exists('purchase_items', 'id')],
            'items.*.receive_quantity' => ['required_with:items', 'numeric', 'gt:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->map(function ($item) {
            return [
                ...$item,
                'receive_quantity' => $this->normalizeDecimal(data_get($item, 'receive_quantity'), 3),
            ];
        })->values()->all();

        $this->merge([
            'update_product_cost' => filter_var($this->input('update_product_cost', false), FILTER_VALIDATE_BOOLEAN),
            'items' => $items,
        ]);
    }

    public function sanitized(): array
    {
        $data = $this->validated();

        $data['update_product_cost'] = (bool) ($data['update_product_cost'] ?? false);
        $data['items'] = collect($data['items'] ?? [])->map(function ($item) {
            return [
                'purchase_item_id' => (int) $item['purchase_item_id'],
                'receive_quantity' => $this->normalizeDecimal($item['receive_quantity'], 3),
            ];
        })->values()->all();

        return $data;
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
