<?php

namespace App\Http\Controllers;

use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Mi perfil" para cualquier rol: foto, nombre y teléfono. */
class AccountController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isBarber()) {
            return redirect()->route('barber.profile.edit');
        }

        return Inertia::render('Account/Edit', [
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

    public function updatePhoto(Request $request, ImageStorage $images): RedirectResponse
    {
        $request->validate(['photo' => ImageStorage::rules(required: true)], [
            'photo.dimensions' => 'La foto debe medir al menos 200×200 px.',
        ]);

        $user = $request->user();
        $user->update(['avatar_path' => $images->replace($user->avatar_path, $request->file('photo'), 'avatars')]);
        Inertia::flash('success', 'Foto de perfil actualizada.');

        return back();
    }

    public function destroyPhoto(Request $request, ImageStorage $images): RedirectResponse
    {
        $user = $request->user();
        $images->delete($user->avatar_path);
        $user->update(['avatar_path' => null]);
        Inertia::flash('success', 'Foto eliminada.');

        return back();
    }
}
