<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServicioRequest;
use App\Http\Resources\ServicioResource;
use App\Models\Servicio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServicioController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Servicios', [
            'services' => ServicioResource::collection(Servicio::orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(ServicioRequest $request): RedirectResponse
    {
        Servicio::create($request->validated());

        Inertia::flash('success', 'Servicio creado.');

        return back();
    }

    public function update(ServicioRequest $request, Servicio $service): RedirectResponse
    {
        $service->update($request->validated());

        Inertia::flash('success', 'Servicio actualizado.');

        return back();
    }

    public function destroy(Servicio $service): RedirectResponse
    {
        $service->retire();

        Inertia::flash('success', 'Servicio retirado.');

        return back();
    }
}
