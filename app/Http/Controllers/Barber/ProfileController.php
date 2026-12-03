<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Admin\BarberController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barber\PortfolioRequest;
use App\Http\Requests\Barber\ProfileRequest;
use App\Http\Resources\BarberResource;
use App\Http\Resources\ReviewResource;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Perfil público del barbero autenticado: datos, foto, portafolio y reseñas recibidas. */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $barber = $request->user()->barber()->withRating()->with('user', 'portfolio')->firstOrFail();

        return Inertia::render('Barber/Profile', [
            'barber' => BarberResource::make($barber)->resolve(),
            'phone' => $request->user()->phone,
            'maxPortfolio' => PortfolioRequest::MAX_ITEMS,
            'reviews' => ReviewResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(20)->get()
            )->resolve(),
        ]);
    }

    public function update(ProfileRequest $request, ImageStorage $images): RedirectResponse
    {
        $barber = $request->user()->barber;

        $request->user()->update($request->safe()->only('name', 'phone'));
        $barber->update([
            ...$request->safe()->only('bio', 'specialty', 'years_experience', 'instagram'),
            ...BarberController::photoChange($request, $barber, $images),
        ]);

        Inertia::flash('success', 'Perfil actualizado.');

        return back();
    }
}
