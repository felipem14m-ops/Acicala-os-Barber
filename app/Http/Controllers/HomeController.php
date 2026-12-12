<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarberResource;
use App\Http\Resources\ServiceResource;
use App\Models\Barber;
use App\Models\Product;
use App\Models\Service;
use App\Services\ImageStorage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'services' => ServiceResource::collection(Service::active()->orderBy('price')->get())->resolve(),
            'barbers' => BarberResource::collection(Barber::active()
                ->with(['user', 'portfolio' => fn ($q) => $q->limit(3)]) // 3 miniaturas por tarjeta
                ->withRating()->get())->resolve(),
            'products' => $this->showcaseProducts(),
        ]);
    }

    /**
     * Vitrina pública: solo productos activos con stock y solo datos de venta
     * (nunca costo ni stock exacto).
     *
     * @return array<int, array{id: int, name: string, category: ?string, price: int, photo_url: ?string, last_units: bool}>
     */
    private function showcaseProducts(): array
    {
        return Product::with('category:id,name,is_active')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name,
                'price' => $p->price,
                'photo_url' => ImageStorage::url($p->photo_path),
                'last_units' => $p->stock <= max(3, $p->min_stock),
            ])
            ->all();
    }
}
