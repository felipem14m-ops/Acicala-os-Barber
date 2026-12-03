<?php

namespace App\Http\Controllers\Api\V1\Barber;

use App\Http\Controllers\Admin\BarberController as AdminBarberController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Barber\PortfolioRequest;
use App\Http\Requests\Barber\ProfileRequest;
use App\Http\Resources\BarberResource;
use App\Http\Resources\PortfolioItemResource;
use App\Http\Resources\ReviewResource;
use App\Models\PortfolioItem;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Módulo Barbero: su perfil público (bio, foto, Instagram) y su portafolio. */
class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $barber = $request->user()->barber()->withRating()->with('user', 'portfolio')->firstOrFail();

        return response()->json([
            'data' => BarberResource::make($barber)->resolve($request),
            'phone' => $request->user()->phone,
            'max_portfolio' => PortfolioRequest::MAX_ITEMS,
            'reviews' => ReviewResource::collection(
                $barber->reviews()->with('client', 'appointment.service')->limit(20)->get()
            )->resolve($request),
        ]);
    }

    /** multipart/form-data (POST) porque puede llevar la foto. */
    public function update(ProfileRequest $request, ImageStorage $images): BarberResource
    {
        $barber = $request->user()->barber;

        $request->user()->update($request->safe()->only('name', 'phone'));
        $barber->update([
            ...$request->safe()->only('bio', 'specialty', 'years_experience', 'instagram'),
            ...AdminBarberController::photoChange($request, $barber, $images),
        ]);

        return BarberResource::make($barber->fresh(['user', 'portfolio']));
    }

    /** multipart/form-data: images[] (hasta 10) + caption opcional. */
    public function storePortfolio(PortfolioRequest $request, ImageStorage $images): AnonymousResourceCollection
    {
        $barber = $request->user()->barber;

        foreach ($request->file('images') as $file) {
            $barber->portfolio()->create([
                'image_path' => $images->store($file, 'portfolio/'.$barber->id),
                'caption' => $request->validated('caption'),
            ]);
        }

        return PortfolioItemResource::collection($barber->portfolio()->get());
    }

    public function destroyPortfolio(PortfolioItem $item, ImageStorage $images): JsonResponse
    {
        $this->authorize('delete', $item);

        $images->delete($item->image_path);
        $item->delete();

        return response()->json(['message' => 'Foto eliminada.']);
    }
}
