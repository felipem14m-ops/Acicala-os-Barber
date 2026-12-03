<?php

namespace App\Http\Controllers\Api\V1\Barber;

use App\Actions\SyncBarberSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\BlockedDayRequest;
use App\Http\Requests\ScheduleRequest;
use App\Models\BlockedDay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo Barbero: horario semanal (con descansos) y días bloqueados. */
class ScheduleController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $barber = $request->user()->barber;

        return response()->json([
            'days' => SyncBarberSchedule::present($barber),
            'blocked_days' => $this->blockedDays($request),
        ]);
    }

    public function update(ScheduleRequest $request, SyncBarberSchedule $sync): JsonResponse
    {
        $barber = $request->user()->barber;
        $sync->handle($barber, $request->validated('days'));

        return response()->json(['message' => 'Horario guardado.', 'days' => SyncBarberSchedule::present($barber->fresh())]);
    }

    public function storeBlockedDay(BlockedDayRequest $request): JsonResponse
    {
        $request->user()->barber->blockedDays()->updateOrCreate(
            ['date' => $request->validated('date')],
            ['reason' => $request->validated('reason')],
        );

        return response()->json(['message' => 'Día bloqueado.', 'blocked_days' => $this->blockedDays($request)], 201);
    }

    public function destroyBlockedDay(Request $request, BlockedDay $blockedDay): JsonResponse
    {
        abort_unless($blockedDay->barber_id === $request->user()->barber?->id, 403);
        $blockedDay->delete();

        return response()->json(['message' => 'Día desbloqueado.', 'blocked_days' => $this->blockedDays($request)]);
    }

    /** @return array<int, array{id: int, date: string, reason: ?string}> */
    private function blockedDays(Request $request): array
    {
        return $request->user()->barber->blockedDays()->whereDate('date', '>=', today())->orderBy('date')
            ->get(['id', 'date', 'reason'])
            ->map(fn (BlockedDay $day) => ['id' => $day->id, 'date' => $day->date->toDateString(), 'reason' => $day->reason])
            ->all();
    }
}
