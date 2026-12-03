<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Horario semanal completo del barbero:
 * days: [{ day_of_week, start_time, end_time, breaks: [{start_time, end_time}] }]
 * Un día que no viene en la lista = no trabaja.
 */
class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'days' => ['present', 'array'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.start_time' => ['required', 'date_format:H:i'],
            'days.*.end_time' => ['required', 'date_format:H:i', 'after:days.*.start_time'],
            'days.*.breaks' => ['array'],
            'days.*.breaks.*.start_time' => ['required', 'date_format:H:i'],
            'days.*.breaks.*.end_time' => ['required', 'date_format:H:i', 'after:days.*.breaks.*.start_time'],
        ];
    }
}
