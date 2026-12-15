<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationActorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Notificaciones: bandeja interna (todos los roles). */
class NotificationController extends Controller
{
    public function __construct(private NotificationActorService $actors) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $page = $request->user()->notifications()->paginate(30);
        $this->actors->attach($page->getCollection(), $request->user());

        return NotificationResource::collection($page)
            ->additional(['meta' => ['unread' => $request->user()->unreadNotifications()->count()]]);
    }

    /** Contador para el badge de la campana. */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    /** Perfil de quien originó la notificación. */
    public function actor(Request $request, string $id): JsonResponse
    {
        $profile = $this->actors->profile($request->user(), $id);
        abort_if($profile === null, 404, 'Esta notificación no tiene un usuario asociado.');

        return response()->json(['data' => $profile]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->update(['read_at' => now()]);

        return response()->json(['message' => 'ok']);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['message' => 'ok']);
    }
}
