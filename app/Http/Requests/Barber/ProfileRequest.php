<?php

namespace App\Http\Requests\Barber;

use App\Services\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;

/** El barbero edita su propio perfil público (nunca el de otro: siempre se usa el usuario autenticado). */
class ProfileRequest extends FormRequest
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
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'photo' => ImageStorage::rules(),
            'remove_photo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['instagram.regex' => 'Escribe solo el usuario de Instagram, por ejemplo @tubarberia.'];
    }
}
