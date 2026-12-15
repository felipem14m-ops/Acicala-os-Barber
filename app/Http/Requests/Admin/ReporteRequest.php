<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El admin ve todo; el barbero solo sus propios números.
        return $this->user()->isAdmin() || ($this->user()->isBarber() && $this->user()->barber !== null);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'barbero_id' => ['nullable', 'integer', 'exists:barberos,id'],
        ];
    }

    public function messages(): array
    {
        return ['to.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.'];
    }

    /** @return array{from: Carbon, to: Carbon, barbero_id: ?int} */
    public function filters(): array
    {
        $from = Carbon::parse($this->validated('from') ?? today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($this->validated('to') ?? today()->endOfMonth())->endOfDay();

        // Máximo 2 años por reporte (rendimiento).
        if ($from->diffInDays($to) > 731) {
            $to = $from->copy()->addYears(2)->endOfDay();
        }

        $barberId = $this->validated('barbero_id') ? (int) $this->validated('barbero_id') : null;
        if (! $this->user()->isAdmin()) {
            $barberId = $this->user()->barber->id; // nunca datos de otro barbero
        }

        return ['from' => $from, 'to' => $to, 'barbero_id' => $barberId];
    }
}
