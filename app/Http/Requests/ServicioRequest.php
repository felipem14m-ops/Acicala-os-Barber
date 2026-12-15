<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'duracion_minutos' => ['required', 'integer', 'min:5', 'max:480'],
            'price' => ['required', 'integer', 'min:0'],
            'activo' => ['boolean'],
        ];
    }
}
