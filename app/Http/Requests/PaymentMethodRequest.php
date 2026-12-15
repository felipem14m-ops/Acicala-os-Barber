<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sort_order' => $this->input('sort_order') ?? 0]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('payment_methods', 'name')->ignore($this->route('paymentMethod'))],
            'description' => ['nullable', 'string', 'max:200'],
            'is_cash' => ['boolean'],
            'requires_reference' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya existe un método de pago con ese nombre.'];
    }
}
