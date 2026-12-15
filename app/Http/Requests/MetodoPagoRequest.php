<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MetodoPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['orden' => $this->input('orden') ?? 0]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('metodos_pago', 'name')->ignore($this->route('paymentMethod'))],
            'description' => ['nullable', 'string', 'max:200'],
            'es_efectivo' => ['boolean'],
            'requiere_referencia' => ['boolean'],
            'activo' => ['boolean'],
            'orden' => ['integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya existe un método de pago con ese nombre.'];
    }
}
