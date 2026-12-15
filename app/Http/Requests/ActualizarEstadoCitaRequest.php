<?php

namespace App\Http\Requests;

use App\Enums\EstadoCita;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarEstadoCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('markStatus', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(EstadoCita::class)->only([
            EstadoCita::Completed, EstadoCita::NoShow, EstadoCita::Confirmed,
        ])]];
    }
}
