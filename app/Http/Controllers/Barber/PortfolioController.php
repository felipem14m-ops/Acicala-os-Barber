<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Http\Requests\Barber\PortfolioRequest;
use App\Models\PortfolioItem;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Portafolio de cortes del barbero autenticado. */
class PortfolioController extends Controller
{
    public function store(PortfolioRequest $request, ImageStorage $images): RedirectResponse
    {
        $barber = $request->user()->barber;
        $files = $request->file('images');

        foreach ($files as $file) {
            $barber->portfolio()->create([
                'image_path' => $images->store($file, 'portfolio/'.$barber->id),
                'caption' => $request->validated('caption'),
            ]);
        }

        Inertia::flash('success', count($files) > 1 ? 'Fotos agregadas al portafolio.' : 'Foto agregada al portafolio.');

        return back();
    }

    public function destroy(PortfolioItem $item, ImageStorage $images): RedirectResponse
    {
        $this->authorize('delete', $item);

        $images->delete($item->image_path);
        $item->delete();

        Inertia::flash('success', 'Foto eliminada.');

        return back();
    }
}
