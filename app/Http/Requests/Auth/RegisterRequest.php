<?php

namespace App\Http\Requests\Auth;

use App\Rules\PasswordDoesNotContainPersonalData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $this->input('name'))),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/[^\d+]/', '', (string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100', "regex:/^[\\pL\\s'.-]+$/u"],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?\d{7,15}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), new PasswordDoesNotContainPersonalData($this->input('name'), $this->input('email'))],
            'data_consent' => ['accepted'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'El nombre solo puede tener letras y espacios.',
            'phone.regex' => 'Escribe un celular válido (solo números, 7 a 15 dígitos).',
            'email.unique' => 'Ya existe una cuenta con ese correo. ¿Quieres ingresar o recuperar tu contraseña?',
            'data_consent.accepted' => 'Debes autorizar el tratamiento de tus datos para crear la cuenta.',
        ];
    }
}
