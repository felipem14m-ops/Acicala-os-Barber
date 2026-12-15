<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiaBloqueadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber();
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:150'],
        ];
    }
}
