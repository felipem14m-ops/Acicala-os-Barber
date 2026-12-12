<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductCategoryRequest;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProductCategoryController extends Controller
{
    public function store(ProductCategoryRequest $request): RedirectResponse
    {
        ProductCategory::create($request->validated());

        Inertia::flash('success', 'Categoría creada.');

        return back();
    }

    public function update(ProductCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        Inertia::flash('success', 'Categoría actualizada.');

        return back();
    }

    /** Solo se elimina si está vacía; con productos se desactiva desde editar. */
    public function destroy(ProductCategory $category): RedirectResponse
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
