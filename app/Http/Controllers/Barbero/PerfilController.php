<?php

namespace App\Http\Controllers\Barbero;

use App\Http\Controllers\Admin\BarberoController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barbero\PerfilRequest;
use App\Http\Requests\Barbero\PortafolioRequest;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\ResenaResource;
use App\Services\AlmacenImagenes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Perfil público del barbero autenticado: datos, foto, portafolio y reseñas recibidas. */
class PerfilController extends Controller
{
    public function edit(Request $request): Response
    {
        $barber = $request->user()->barber()->withRating()->with('user', 'portfolio')->firstOrFail();

        return Inertia::render('Barbero/Perfil', [
            'barber' => BarberoResource::make($barber)->resolve(),
            'phone' => $request->user()->phone,
            'maxPortfolio' => PortafolioRequest::MAX_ITEMS,
            'reviews' => ResenaResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(20)->get()
            )->resolve(),
        ]);
    }

    public function update(PerfilRequest $request, AlmacenImagenes $images): RedirectResponse
    {
        $barber = $request->user()->barber;

        $request->user()->update($request->safe()->only('name', 'phone'));
        $barber->update([
            ...$request->safe()->only('bio', 'specialty', 'anios_experiencia', 'instagram'),
            ...BarberoController::photoChange($request, $barber, $images),
        ]);

        Inertia::flash('success', 'Perfil actualizado.');

        return back();
    }
}
