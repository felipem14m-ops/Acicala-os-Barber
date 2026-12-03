<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
        ];
    }

    /** Protección: el admin no puede quitarse a sí mismo el rol ni desactivarse (evita quedar sin acceso). */
    public function after(): array
    {
        return [function (Validator $validator) {
            $user = $this->route('user');
            if ($user && $user->is($this->user())) {
                if ($this->input('role') !== UserRole::Admin->value) {
                    $validator->errors()->add('role', 'No puedes quitarte el rol de administrador.');
                }
                if (! $this->boolean('is_active', true)) {
                    $validator->errors()->add('is_active', 'No puedes desactivar tu propia cuenta.');
                }
            }
        }];
    }
}
