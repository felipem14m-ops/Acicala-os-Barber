<?php

namespace App\Http\Requests;

use App\Services\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $creating = ! $this->route('product');

        return [
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => ImageStorage::rules(required: $creating),
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'initial_stock' => [$creating ? 'required' : 'prohibited', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Cada producto necesita una foto.',
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
            'product_category_id.required' => 'Elige una categoría.',
        ];
    }
}
