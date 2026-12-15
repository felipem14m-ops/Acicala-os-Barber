<?php

namespace App\Http\Controllers;

use App\Services\AlmacenImagenes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Mi perfil" para cualquier rol: foto, nombre y teléfono. */
class CuentaController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isBarber()) {
            return redirect()->route('barber.profile.edit');
        }

        return Inertia::render('Cuenta/Editar', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatarUrl(),
                'member_since' => $user->created_at?->toDateString(),
            ],
            'stats' => $user->isClient() ? $user->clientStats() : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $request->user()->update($data);
        Inertia::flash('success', 'Datos actualizados.');

        return back();
    }

    public function updatePhoto(Request $request, AlmacenImagenes $images): RedirectResponse
    {
        $request->validate(['photo' => AlmacenImagenes::rules(required: true)], [
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
        ]);

        $user = $request->user();
        $user->update(['ruta_avatar' => $images->replace($user->ruta_avatar, $request->file('photo'), 'avatars')]);
        Inertia::flash('success', 'Foto de perfil actualizada.');

        return back();
    }

    public function destroyPhoto(Request $request, AlmacenImagenes $images): RedirectResponse
    {
        $user = $request->user();
        $images->delete($user->ruta_avatar);
        $user->update(['ruta_avatar' => null]);
        Inertia::flash('success', 'Foto eliminada.');

        return back();
    }
}
