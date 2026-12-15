<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaProductoRequest;
use App\Models\CategoriaProducto;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CategoriaProductoController extends Controller
{
    public function store(CategoriaProductoRequest $request): RedirectResponse
    {
        CategoriaProducto::create($request->validated());

        Inertia::flash('success', 'Categoría creada.');

        return back();
    }

    public function update(CategoriaProductoRequest $request, CategoriaProducto $category): RedirectResponse
    {
        $category->update($request->validated());

        Inertia::flash('success', 'Categoría actualizada.');

        return back();
    }

    /** Solo se elimina si está vacía; con productos se desactiva desde editar. */
    public function destroy(CategoriaProducto $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            Inertia::flash('error', 'La categoría tiene productos: desactívala en lugar de eliminarla.');

            return back();
        }

        $category->delete();

        Inertia::flash('success', 'Categoría eliminada.');

        return back();
    }
}
