<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveBarber;
use App\Http\Controllers\Controller;
use App\Http\Requests\BarberRequest;
use App\Http\Resources\BarberResource;
use App\Http\Resources\ServiceResource;
use App\Models\Barber;
use App\Models\Service;
use App\Services\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BarberController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Barbers', [
            'barbers' => BarberResource::collection(Barber::with('user', 'services')->withRating()->get())->resolve(),
            'services' => ServiceResource::collection(Service::active()->orderBy('name')->get())->resolve(),
        ]);
    }

    public function store(BarberRequest $request, SaveBarber $saveBarber): RedirectResponse
    {
        $saveBarber->create($request);

        Inertia::flash('success', 'Barbero creado.');

        return back();
    }

    public function update(BarberRequest $request, Barber $barber, SaveBarber $saveBarber): RedirectResponse
    {
        $saveBarber->update($request, $barber);

        Inertia::flash('success', 'Barbero actualizado.');

        return back();
    }

    /** Nueva foto o quitar la actual. Lo usan el admin y el propio barbero. */
    public static function photoChange(FormRequest $request, Barber $barber, ImageStorage $images): array
    {
        if ($request->hasFile('photo')) {
            return ['photo_path' => $images->replace($barber->photo_path, $request->file('photo'), 'barbers')];
        }

        if ($request->boolean('remove_photo') && $barber->photo_path) {
            $images->delete($barber->photo_path);

            return ['photo_path' => null];
        }

        return [];
    }
}
