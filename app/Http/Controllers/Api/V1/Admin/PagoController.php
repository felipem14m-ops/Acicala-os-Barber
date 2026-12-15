<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PagoBarberoRequest;
use App\Models\Barbero;
use App\Models\PagoBarbero;
use App\Queries\PanelAdmin;
use App\Services\PagoBarberoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Módulo Admin: pagos (liquidaciones) a barberos. */
class PagoController extends Controller
{
    public function __construct(private PagoBarberoService $payouts) {}

    /** ?month=YYYY-MM&barbero_id= */
    public function index(Request $request, PanelAdmin $dashboard): JsonResponse
    {
        $filters = $request->validate([
            'barbero_id' => ['nullable', 'integer', 'exists:barberos,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return response()->json($dashboard->payments($month, $filters['barbero_id'] ?? null));
    }

    public function store(PagoBarberoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $barber = Barbero::with('user')->findOrFail($data['barbero_id']);
        $payout = $this->payouts->pay($barber, Carbon::parse($data['until']), $data, $request->user());

        return response()->json([
            'message' => 'Pago registrado.',
            'data' => $payout->load('barber.user', 'creator')->toRow(),
        ], 201);
    }

    /** Anular: sus cortes vuelven a quedar pendientes. */
    public function destroy(PagoBarbero $payout): JsonResponse
    {
        $this->payouts->void($payout);

        return response()->json(['message' => 'Pago anulado. Sus cortes volvieron a quedar pendientes.']);
    }
}
