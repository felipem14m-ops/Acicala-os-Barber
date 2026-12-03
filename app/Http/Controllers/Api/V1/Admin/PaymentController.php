<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PayoutRequest;
use App\Models\Barber;
use App\Models\BarberPayout;
use App\Queries\AdminDashboard;
use App\Services\PayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Módulo Admin: pagos (liquidaciones) a barberos. */
class PaymentController extends Controller
{
    public function __construct(private PayoutService $payouts) {}

    /** ?month=YYYY-MM&barber_id= */
    public function index(Request $request, AdminDashboard $dashboard): JsonResponse
    {
        $filters = $request->validate([
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return response()->json($dashboard->payments($month, $filters['barber_id'] ?? null));
    }

    public function store(PayoutRequest $request): JsonResponse
    {
        $data = $request->validated();
        $barber = Barber::with('user')->findOrFail($data['barber_id']);
        $payout = $this->payouts->pay($barber, Carbon::parse($data['until']), $data, $request->user());

        return response()->json([
            'message' => 'Pago registrado.',
            'data' => $payout->load('barber.user', 'creator')->toRow(),
        ], 201);
    }

    /** Anular: sus cortes vuelven a quedar pendientes. */
    public function destroy(BarberPayout $payout): JsonResponse
    {
        $this->payouts->void($payout);

        return response()->json(['message' => 'Pago anulado. Sus cortes volvieron a quedar pendientes.']);
    }
}
