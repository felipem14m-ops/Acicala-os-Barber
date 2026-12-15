<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificacionResource;
use App\Services\RemitenteNotificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Notificaciones internas (canal database). */
class NotificacionController extends Controller
{
    public function __construct(private RemitenteNotificacionService $actors) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Notificaciones/Listado', [
            'notifications' => NotificacionResource::collection($this->actors->attach($user->notifications()->limit(50)->get(), $user))->resolve(),
        ]);
    }

    /** Últimas notificaciones para el panel de la campana (JSON). */
    public function recent(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => NotificacionResource::collection($this->actors->attach($user->notifications()->limit(8)->get(), $user))->resolve(),
        ]);
    }

    /** Perfil de quien originó la notificación (JSON para el modal de la campana). */
    public function actor(Request $request, string $id): JsonResponse
    {
        $profile = $this->actors->profile($request->user(), $id);
        abort_if($profile === null, 404, 'Esta notificación no tiene un usuario asociado.');

        return response()->json(['data' => $profile]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->whereKey($id)->update(['read_at' => now()]);

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
