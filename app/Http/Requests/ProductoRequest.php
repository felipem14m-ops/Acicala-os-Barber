<?php

namespace App\Http\Requests;

use App\Services\AlmacenImagenes;
use Illuminate\Foundation\Http\FormRequest;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $creating = ! $this->route('product');

        return [
            'categoria_producto_id' => ['required', 'integer', 'exists:categorias_productos,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => AlmacenImagenes::rules(required: $creating),
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
            'initial_stock' => [$creating ? 'required' : 'prohibited', 'integer', 'min:0', 'max:100000'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Cada producto necesita una foto.',
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
            'categoria_producto_id.required' => 'Elige una categoría.',
        ];
    }
}
