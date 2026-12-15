<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarberoResource;
use App\Http\Resources\ServicioResource;
use App\Models\Barbero;
use App\Models\Producto;
use App\Models\Servicio;
use App\Services\AlmacenImagenes;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Inicio', [
            'services' => ServicioResource::collection(Servicio::active()->orderBy('price')->get())->resolve(),
            'barbers' => BarberoResource::collection(Barbero::active()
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
        return Producto::with('category:id,name,activo')
            ->where('activo', true)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($q) => $q->where('activo', true))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (Producto $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name,
                'price' => $p->price,
                'photo_url' => AlmacenImagenes::url($p->ruta_foto),
                'last_units' => $p->stock <= max(3, $p->stock_minimo),
            ])
            ->all();
    }
}
