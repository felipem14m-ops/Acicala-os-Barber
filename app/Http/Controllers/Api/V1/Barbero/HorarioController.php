<?php

namespace App\Http\Controllers\Api\V1\Barbero;

use App\Actions\SincronizarHorarioBarbero;
use App\Http\Controllers\Controller;
use App\Http\Requests\DiaBloqueadoRequest;
use App\Http\Requests\HorarioRequest;
use App\Models\DiaBloqueado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Barbero: horario semanal (con descansos) y días bloqueados. */
class HorarioController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $barber = $request->user()->barber;

        return response()->json([
            'days' => SincronizarHorarioBarbero::present($barber),
            'blocked_days' => $this->blockedDays($request),
        ]);
    }

    public function update(HorarioRequest $request, SincronizarHorarioBarbero $sync): JsonResponse
    {
        $barber = $request->user()->barber;
        $sync->handle($barber, $request->validated('days'));

        return response()->json(['message' => 'Horario guardado.', 'days' => SincronizarHorarioBarbero::present($barber->fresh())]);
    }

    public function storeBlockedDay(DiaBloqueadoRequest $request): JsonResponse
    {
        $request->user()->barber->blockedDays()->updateOrCreate(
            ['date' => $request->validated('date')],
            ['reason' => $request->validated('reason')],
        );

        return response()->json(['message' => 'Día bloqueado.', 'blocked_days' => $this->blockedDays($request)], 201);
    }

    public function destroyBlockedDay(Request $request, DiaBloqueado $blockedDay): JsonResponse
    {
        abort_unless($blockedDay->barbero_id === $request->user()->barber?->id, 403);
        $blockedDay->delete();

        return response()->json(['message' => 'Día desbloqueado.', 'blocked_days' => $this->blockedDays($request)]);
    }

    /** @return array<int, array{id: int, date: string, reason: ?string}> */
    private function blockedDays(Request $request): array
    {
        return $request->user()->barber->blockedDays()->whereDate('date', '>=', today())->orderBy('date')
            ->get(['id', 'date', 'reason'])
            ->map(fn (DiaBloqueado $day) => ['id' => $day->id, 'date' => $day->date->toDateString(), 'reason' => $day->reason])
            ->all();
    }
}
