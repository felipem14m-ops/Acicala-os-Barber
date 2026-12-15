<?php

namespace App\Http\Requests;

use App\Services\AlmacenImagenes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class BarberoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $barber = $this->route('barber');
        $creating = $barber === null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('usuarios', 'email')->ignore($barber?->usuario_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$creating ? 'required' : 'nullable', 'string', Password::defaults()],
            'bio' => ['nullable', 'string', 'max:500'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'anios_experiencia' => ['nullable', 'integer', 'min:0', 'max:60'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'photo' => AlmacenImagenes::rules(),
            'remove_photo' => ['boolean'],
            'activo' => ['boolean'],
            'porcentaje_comision' => ['sometimes', 'required', 'integer', 'min:0', 'max:100'],
            'service_ids' => ['array'],
            'service_ids.*' => ['integer', 'exists:servicios,id'],
        ];
    }
}
