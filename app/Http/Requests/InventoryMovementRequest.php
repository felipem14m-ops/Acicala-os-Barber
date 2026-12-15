<?php

namespace App\Http\Requests;

use App\Enums\MovementReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'reason' => ['required', Rule::enum(MovementReason::class)->except([MovementReason::Initial])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'payment_method_id' => ['required_if:reason,sale', 'nullable', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'payment_reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method_id.required_if' => 'Elige el método de pago de la venta.',
            'payment_method_id.exists' => 'Ese método de pago no está disponible.',
        ];
    }
}
