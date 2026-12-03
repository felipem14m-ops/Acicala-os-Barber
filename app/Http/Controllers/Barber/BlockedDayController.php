<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlockedDayRequest;
use App\Models\BlockedDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlockedDayController extends Controller
{
    public function store(BlockedDayRequest $request): RedirectResponse
    {
        $request->user()->barber->blockedDays()->updateOrCreate(
            ['date' => $request->validated('date')],
            ['reason' => $request->validated('reason')],
        );

        Inertia::flash('success', 'Día bloqueado.');

        return back();
    }

    public function destroy(Request $request, BlockedDay $blockedDay): RedirectResponse
    {
        abort_unless($blockedDay->barber_id === $request->user()->barber?->id, 403);
        $blockedDay->delete();

        Inertia::flash('success', 'Día desbloqueado.');

        return back();
    }
}
