<?php

namespace App\Http\Requests;

use App\Models\ProductCategory;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductCategoryRequest extends FormRequest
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
        /** @var ProductCategory $productCategory */
        $productCategory = $this->route('product_category');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('product_categories', 'name')->ignore($productCategory->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function sanitized(): array
    {
        $data = $this->validated();
        $data['name'] = EntityInput::normalizeText($data['name'] ?? '');
        $data['description'] = EntityInput::normalizeText($data['description'] ?? '');
        $data['status'] = (bool) ($data['status'] ?? true);

        return EntityInput::emptyStringsToNull($data);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => EntityInput::normalizeText($this->input('name', '')),
            'description' => EntityInput::normalizeText($this->input('description', '')),
        ]);
    }
}
