<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\PasswordDoesNotContainPersonalData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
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
        $user = User::where('email', $this->input('email'))->first(['name', 'email']);

        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), new PasswordDoesNotContainPersonalData($user?->name, $this->input('email'))],
        ];
    }
}
