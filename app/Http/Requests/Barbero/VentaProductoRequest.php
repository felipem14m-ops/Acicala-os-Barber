<?php

namespace App\Http\Requests\Barbero;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VentaProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber() && $this->user()->barber !== null;
    }

    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('activo', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')->where('activo', true)],
            'referencia_pago' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'producto_id.exists' => 'Ese producto no está disponible para la venta.',
            'metodo_pago_id.required' => 'Elige el método de pago.',
            'metodo_pago_id.exists' => 'Ese método de pago no está disponible.',
        ];
    }
}
