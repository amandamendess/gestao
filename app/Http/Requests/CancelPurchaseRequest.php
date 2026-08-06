<?php

namespace App\Http\Requests;

use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;

class CancelPurchaseRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => EntityInput::normalizeText($this->input('reason', '')),
        ]);
    }

    public function sanitized(): array
    {
        return [
            'reason' => EntityInput::normalizeText($this->validated('reason')),
        ];
    }
}
