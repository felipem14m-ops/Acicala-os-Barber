<?php

namespace App\Http\Requests\Admin;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(RolUsuario::class)],
            'activo' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
        ];
    }

    /** Protección: el admin no puede quitarse a sí mismo el rol ni desactivarse (evita quedar sin acceso). */
    public function after(): array
    {
        return [function (Validator $validator) {
            $user = $this->route('user');
            if ($user && $user->is($this->user())) {
                if ($this->input('role') !== RolUsuario::Admin->value) {
                    $validator->errors()->add('role', 'No puedes quitarte el rol de administrador.');
                }
                if (! $this->boolean('activo', true)) {
                    $validator->errors()->add('activo', 'No puedes desactivar tu propia cuenta.');
                }
            }
        }];
    }
}
