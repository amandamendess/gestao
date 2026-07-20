<?php

namespace App\Http\Requests;

use App\Models\MeasurementUnit;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeasurementUnitRequest extends FormRequest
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
        /** @var MeasurementUnit $measurementUnit */
        $measurementUnit = $this->route('measurement_unit');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('measurement_units', 'name')->ignore($measurementUnit->id)],
            'abbreviation' => ['required', 'string', 'max:10', Rule::unique('measurement_units', 'abbreviation')->ignore($measurementUnit->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'allows_decimal' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function sanitized(): array
    {
        $data = $this->validated();
        $data['name'] = EntityInput::normalizeText($data['name'] ?? '');
        $data['abbreviation'] = strtoupper(EntityInput::normalizeText($data['abbreviation'] ?? ''));
        $data['description'] = EntityInput::normalizeText($data['description'] ?? '');
        $data['allows_decimal'] = (bool) ($data['allows_decimal'] ?? false);
        $data['status'] = (bool) ($data['status'] ?? true);

        return EntityInput::emptyStringsToNull($data);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => EntityInput::normalizeText($this->input('name', '')),
            'abbreviation' => strtoupper(EntityInput::normalizeText($this->input('abbreviation', ''))),
            'description' => EntityInput::normalizeText($this->input('description', '')),
        ]);
    }
}
