<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Controller;
use App\Http\Requests\Barbero\PortafolioRequest;
use App\Models\ItemPortafolio;
use App\Services\AlmacenImagenes;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Portafolio de cortes del barbero autenticado. */
class PortafolioController extends Controller
{
    public function store(PortafolioRequest $request, AlmacenImagenes $images): RedirectResponse
    {
        $barber = $request->user()->barber;
        $files = $request->file('images');

        foreach ($files as $file) {
            $barber->portfolio()->create([
                'ruta_imagen' => $images->store($file, 'portfolio/'.$barber->id),
                'caption' => $request->validated('caption'),
            ]);
        }

        Inertia::flash('success', count($files) > 1 ? 'Fotos agregadas al portafolio.' : 'Foto agregada al portafolio.');

        return back();
    }

    public function destroy(ItemPortafolio $item, AlmacenImagenes $images): RedirectResponse
    {
        $this->authorize('delete', $item);

        $images->delete($item->ruta_imagen);
        $item->delete();

        Inertia::flash('success', 'Foto eliminada.');

        return back();
    }
}
