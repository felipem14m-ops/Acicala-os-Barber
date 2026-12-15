<?php

namespace App\Http\Requests\Autenticacion;

use App\Models\Usuario;
use App\Rules\ContrasenaSinDatosPersonales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RestablecerContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $user = Usuario::where('email', $this->input('email'))->first(['name', 'email']);

        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), new ContrasenaSinDatosPersonales($user?->name, $this->input('email'))],
        ];
    }
}
