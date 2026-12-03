<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Services', [
            'services' => ServiceResource::collection(Service::orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Service::create($request->validated());

        Inertia::flash('success', 'Servicio creado.');

        return back();
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        Inertia::flash('success', 'Servicio actualizado.');

        return back();
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->retire();

        Inertia::flash('success', 'Servicio retirado.');

        return back();
    }
}
