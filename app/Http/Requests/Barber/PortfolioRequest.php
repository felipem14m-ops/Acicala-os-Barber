<?php

namespace App\Http\Requests\Barber;

use App\Services\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioRequest extends FormRequest
{
    /** Máximo de fotos por barbero, para no llenar el disco. */
    public const MAX_ITEMS = 30;

    public function authorize(): bool
    {
        return $this->user()->isBarber() && $this->user()->barber !== null;
    }

    public function rules(): array
    {
        $used = $this->user()->barber?->portfolio()->count() ?? 0;
        $left = max(self::MAX_ITEMS - $used, 0);

        return [
            'images' => ['required', 'array', 'min:1', 'max:'.min(10, $left)],
            'images.*' => ImageStorage::rules(required: true),
            'caption' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.max' => 'Puedes subir hasta 10 fotos a la vez y '.self::MAX_ITEMS.' en total.',
            'images.required' => 'Elige al menos una foto.',
        ];
    }
}
