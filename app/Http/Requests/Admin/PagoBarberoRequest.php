<?php

namespace App\Http\Requests\Admin;

use App\Models\PagoBarbero;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Registrar un pago (liquidación) a un barbero. */
class PagoBarberoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'barbero_id' => ['required', 'integer', 'exists:barberos,id'],
            'until' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(PagoBarbero::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['until.before_or_equal' => 'La fecha no puede ser futura.'];
    }
}
