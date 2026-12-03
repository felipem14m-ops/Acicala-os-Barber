<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PayoutRequest;
use App\Models\Barber;
use App\Models\BarberPayout;
use App\Queries\AdminDashboard;
use App\Services\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pagos a barberos: % de comisión de cada uno, lo pendiente por pagar,
 * registrar pagos (liquidaciones) y su historial.
 */
class PaymentController extends Controller
{
    public function __construct(private PayoutService $payouts, private AdminDashboard $dashboard) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'barber_id' => ['nullable', 'integer', 'exists:barbers,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return Inertia::render('Admin/Payments', $this->dashboard->payments($month, $filters['barber_id'] ?? null));
    }

    public function store(PayoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $barber = Barber::with('user')->findOrFail($data['barber_id']);
        $payout = $this->payouts->pay($barber, Carbon::parse($data['until']), $data, $request->user());

        Inertia::flash('success', 'Pago registrado: $'.number_format($payout->barber_amount, 0, ',', '.')." a {$barber->user->name}.");

        return back();
    }

    public function destroy(BarberPayout $payout): RedirectResponse
    {
        $this->payouts->void($payout);
        Inertia::flash('success', 'Pago anulado. Sus cortes volvieron a quedar pendientes.');

        return back();
    }

    /** Cambiar el % que se queda el barbero (aplica a los próximos cortes atendidos). */
    public function commission(Request $request, Barber $barber): RedirectResponse
    {
        $data = $request->validate(['commission_rate' => ['required', 'integer', 'min:0', 'max:100']]);
        $this->payouts->changeCommission($barber, $data['commission_rate']);

        Inertia::flash('success', "Comisión de {$barber->user->name}: {$barber->commission_rate} % barbero · ".(100 - $barber->commission_rate).' % barbería.');

        return back();
    }
}
