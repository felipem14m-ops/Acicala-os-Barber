<?php

namespace App\Http\Requests\Barber;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber() && $this->user()->barber !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'payment_reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.exists' => 'Ese producto no está disponible para la venta.',
            'payment_method_id.required' => 'Elige el método de pago.',
            'payment_method_id.exists' => 'Ese método de pago no está disponible.',
        ];
    }
}
