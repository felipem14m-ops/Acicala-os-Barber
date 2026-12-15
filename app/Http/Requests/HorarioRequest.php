<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Horario semanal completo del barbero:
 * days: [{ dia_semana, hora_inicio, hora_fin, breaks: [{hora_inicio, hora_fin}] }]
 * Un día que no viene en la lista = no trabaja.
 */
class HorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'days' => ['present', 'array'],
            'days.*.dia_semana' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.hora_inicio' => ['required', 'date_format:H:i'],
            'days.*.hora_fin' => ['required', 'date_format:H:i', 'after:days.*.hora_inicio'],
            'days.*.breaks' => ['array'],
            'days.*.breaks.*.hora_inicio' => ['required', 'date_format:H:i'],
            'days.*.breaks.*.hora_fin' => ['required', 'date_format:H:i', 'after:days.*.breaks.*.hora_inicio'],
        ];
    }
}
