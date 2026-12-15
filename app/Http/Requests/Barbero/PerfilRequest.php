<?php

namespace App\Http\Requests\Barbero;

use App\Services\AlmacenImagenes;
use Illuminate\Foundation\Http\FormRequest;

/** El barbero edita su propio perfil público (nunca el de otro: siempre se usa el usuario autenticado). */
class PerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isBarber() && $this->user()->barber !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:500'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'anios_experiencia' => ['nullable', 'integer', 'min:0', 'max:60'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'photo' => AlmacenImagenes::rules(),
            'remove_photo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['instagram.regex' => 'Escribe solo el usuario de Instagram, por ejemplo @tubarberia.'];
    }
}
