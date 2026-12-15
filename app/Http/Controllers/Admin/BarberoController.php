<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GuardarBarbero;
use App\Http\Controllers\Controller;
use App\Http\Requests\BarberoRequest;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use App\Models\Servicio;
use App\Services\AlmacenImagenes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BarberoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Barberos', [
            'barbers' => BarberoResource::collection(Barbero::with('user', 'services')->withRating()->get())->resolve(),
            'services' => ServicioResource::collection(Servicio::active()->orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(BarberoRequest $request, GuardarBarbero $saveBarber): RedirectResponse
    {
        $saveBarber->create($request);

        Inertia::flash('success', 'Barbero creado.');

        return back();
    }

    public function update(BarberoRequest $request, Barbero $barber, GuardarBarbero $saveBarber): RedirectResponse
    {
        $saveBarber->update($request, $barber);

        Inertia::flash('success', 'Barbero actualizado.');

        return back();
    }

    /** Nueva foto o quitar la actual. Lo usan el admin y el propio barbero. */
    public static function photoChange(FormRequest $request, Barbero $barber, AlmacenImagenes $images): array
    {
        if ($request->hasFile('photo')) {
            return ['ruta_foto' => $images->replace($barber->ruta_foto, $request->file('photo'), 'barbers')];
        }

        if ($request->boolean('remove_photo') && $barber->ruta_foto) {
            $images->delete($barber->ruta_foto);

            return ['ruta_foto' => null];
        }

        return [];
    }
}
