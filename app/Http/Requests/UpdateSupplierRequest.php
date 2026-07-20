<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use App\Support\BrazilianDocument;
use App\Support\EntityInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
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
        /** @var Supplier $supplier */
        $supplier = $this->route('supplier');

        return [
            'type' => ['required', Rule::in(EntityInput::TYPES)],
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'document' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('suppliers', 'document')->ignore($supplier->id),
                function (string $attribute, mixed $value, \Closure $fail) {
                    $document = EntityInput::digits((string) $value);

                    if ($document === '') {
                        return;
                    }

                    $type = $this->input('type');
                    if (! BrazilianDocument::isValidForType($type, $document)) {
                        $fail($type === 'company' ? 'Informe um CNPJ valido.' : 'Informe um CPF valido.');
                    }
                },
            ],
            'state_registration' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'zip_code' => ['nullable', 'digits:8'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', Rule::in(EntityInput::STATES)],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    public function sanitized(): array
    {
        $data = EntityInput::normalizeBase($this->validated());
        $data['status'] = (bool) ($data['status'] ?? true);

        if (($data['type'] ?? null) === 'individual') {
            $data['trade_name'] = null;
            $data['state_registration'] = null;
        }

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $payload = EntityInput::trimInputs($this->all());

        foreach (['document', 'zip_code', 'phone', 'mobile', 'contact_phone'] as $digitField) {
            $payload[$digitField] = EntityInput::digits((string) ($payload[$digitField] ?? ''));
        }

        foreach (['email', 'contact_email'] as $emailField) {
            if (isset($payload[$emailField])) {
                $payload[$emailField] = strtolower((string) $payload[$emailField]);
            }
        }

        if (isset($payload['state'])) {
            $payload['state'] = strtoupper((string) $payload['state']);
        }

        $this->merge($payload);
    }
}
