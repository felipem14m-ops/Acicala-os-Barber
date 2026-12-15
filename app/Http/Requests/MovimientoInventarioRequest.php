<?php

namespace App\Http\Requests;

use App\Enums\MotivoMovimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovimientoInventarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'reason' => ['required', Rule::enum(MotivoMovimiento::class)->except([MotivoMovimiento::Initial])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'precio_unitario' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'metodo_pago_id' => ['required_if:reason,sale', 'nullable', 'integer', Rule::exists('metodos_pago', 'id')->where('activo', true)],
            'referencia_pago' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'metodo_pago_id.required_if' => 'Elige el método de pago de la venta.',
            'metodo_pago_id.exists' => 'Ese método de pago no está disponible.',
        ];
    }
}
