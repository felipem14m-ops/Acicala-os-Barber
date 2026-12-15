<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PagoBarberoRequest;
use App\Models\Barbero;
use App\Models\PagoBarbero;
use App\Queries\PanelAdmin;
use App\Services\PagoBarberoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pagos a barberos: % de comisión de cada uno, lo pendiente por pagar,
 * registrar pagos (liquidaciones) y su historial.
 */
class PagoController extends Controller
{
    public function __construct(private PagoBarberoService $payouts, private PanelAdmin $dashboard) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'barbero_id' => ['nullable', 'integer', 'exists:barberos,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = Carbon::createFromFormat('Y-m', $filters['month'] ?? now()->format('Y-m'))->startOfMonth();

        return Inertia::render('Admin/Pagos', $this->dashboard->payments($month, $filters['barbero_id'] ?? null));
    }

    public function store(PagoBarberoRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $barber = Barbero::with('user')->findOrFail($data['barbero_id']);
        $payout = $this->payouts->pay($barber, Carbon::parse($data['until']), $data, $request->user());

        Inertia::flash('success', 'Pago registrado: $'.number_format($payout->monto_barbero, 0, ',', '.')." a {$barber->user->name}.");

        return back();
    }

    public function destroy(PagoBarbero $payout): RedirectResponse
    {
        $this->payouts->void($payout);
        Inertia::flash('success', 'Pago anulado. Sus cortes volvieron a quedar pendientes.');

        return back();
    }

    /** Cambiar el % que se queda el barbero (aplica a los próximos cortes atendidos). */
    public function commission(Request $request, Barbero $barber): RedirectResponse
    {
        $data = $request->validate(['porcentaje_comision' => ['required', 'integer', 'min:0', 'max:100']]);
        $this->payouts->changeCommission($barber, $data['porcentaje_comision']);

        Inertia::flash('success', "Comisión de {$barber->user->name}: {$barber->porcentaje_comision} % barbero · ".(100 - $barber->porcentaje_comision).' % barbería.');

        return back();
    }
}
