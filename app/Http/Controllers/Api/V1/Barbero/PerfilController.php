<?php

namespace App\Http\Controllers\Api\V1\Barbero;

use App\Http\Controllers\Admin\BarberoController as AdminBarberController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barbero\PerfilRequest;
use App\Http\Requests\Barbero\PortafolioRequest;
use App\Http\Resources\BarberoResource;
use App\Http\Resources\ItemPortafolioResource;
use App\Http\Resources\ResenaResource;
use App\Models\ItemPortafolio;
use App\Services\AlmacenImagenes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Barbero: su perfil público (bio, foto, Instagram) y su portafolio. */
class PerfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $barber = $request->user()->barber()->withRating()->with('user', 'portfolio')->firstOrFail();

        return response()->json([
            'data' => BarberoResource::make($barber)->resolve($request),
            'phone' => $request->user()->phone,
            'max_portfolio' => PortafolioRequest::MAX_ITEMS,
            'reviews' => ResenaResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(20)->get()
            )->resolve($request),
        ]);
    }

    /** multipart/form-data (POST) porque puede llevar la foto. */
    public function update(PerfilRequest $request, AlmacenImagenes $images): BarberoResource
    {
        $barber = $request->user()->barber;

        $request->user()->update($request->safe()->only('name', 'phone'));
        $barber->update([
            ...$request->safe()->only('bio', 'specialty', 'anios_experiencia', 'instagram'),
            ...AdminBarberController::photoChange($request, $barber, $images),
        ]);

        return BarberoResource::make($barber->fresh(['user', 'portfolio']));
    }

    /** multipart/form-data: images[] (hasta 10) + caption opcional. */
    public function storePortfolio(PortafolioRequest $request, AlmacenImagenes $images): AnonymousResourceCollection
    {
        $barber = $request->user()->barber;

        foreach ($request->file('images') as $file) {
            $barber->portfolio()->create([
                'ruta_imagen' => $images->store($file, 'portfolio/'.$barber->id),
                'caption' => $request->validated('caption'),
            ]);
        }

        return ItemPortafolioResource::collection($barber->portfolio()->get());
    }

    public function destroyPortfolio(ItemPortafolio $item, AlmacenImagenes $images): JsonResponse
    {
        $this->authorize('delete', $item);

        $images->delete($item->ruta_imagen);
        $item->delete();

        return response()->json(['message' => 'Foto eliminada.']);
    }
}
