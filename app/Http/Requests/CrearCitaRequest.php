<?php

namespace App\Http\Requests;

use App\Models\Cita;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CrearCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Cita::class);
    }

    public function rules(): array
    {
        return [
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'barbero_id' => ['required', 'integer', 'exists:barberos,id'],
            'inicia_en' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'inicia_en.required' => 'Elige un horario.',
            'inicia_en.after' => 'El horario debe ser en el futuro.',
        ];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->validated('inicia_en'))->setTimezone(config('app.timezone'));
    }
}
