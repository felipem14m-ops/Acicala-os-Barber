<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReporteExcel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReporteRequest;
use App\Models\Barbero;
use App\Services\ReporteService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reportes del negocio con filtros por fecha y barbero; exporta a PDF y Excel. */
class ReporteController extends Controller
{
    public function __construct(protected ReporteService $reports) {}

    public function index(ReporteRequest $request): Response
    {
        $filters = $request->filters();

        $isAdmin = $request->user()->isAdmin();

        return Inertia::render('Reportes/Listado', [
            'scope' => $isAdmin ? 'admin' : 'barber',
            'filters' => $this->presentFilters($filters),
            'barbers' => $isAdmin ? $this->barberOptions() : [],
            'report' => $this->reports->build($filters),
        ]);
    }

    public function pdf(ReporteRequest $request): HttpResponse
    {
        $filters = $request->filters();
        $html = view('reports.pdf', [
            'report' => $this->reports->build($filters),
            'filters' => $this->presentFilters($filters),
            'appName' => config('app.name'),
            'scope' => $request->user()->isAdmin() ? 'admin' : 'barber',
            'generatedAt' => now()->format('d/m/Y g:i a'),
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false); // no cargar recursos externos
        $options->set('defaultFont', 'DejaVu Sans'); // soporta tildes y ñ
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->fileName($filters, 'pdf').'"',
        ]);
    }

    public function excel(ReporteRequest $request, ReporteExcel $excel): StreamedResponse
    {
        $filters = $request->filters();
        $spreadsheet = $excel->build($this->reports->build($filters), $this->presentFilters($filters), config('app.name'));

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $this->fileName($filters, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    protected function presentFilters(array $filters): array
    {
        $barber = $filters['barbero_id'] ? Barbero::with('user')->find($filters['barbero_id']) : null;

        return [
            'from' => $filters['from']->toDateString(),
            'to' => $filters['to']->toDateString(),
            'barbero_id' => $filters['barbero_id'],
            'barber_name' => $barber?->user->name,
            'period_label' => $filters['from']->format('d/m/Y').' – '.$filters['to']->format('d/m/Y'),
        ];
    }

    protected function barberOptions(): array
    {
        return Barbero::with('user')->get()
            ->map(fn ($b) => ['id' => $b->id, 'name' => $b->user->name.($b->activo ? '' : ' (inactivo)')])
            ->sortBy('name')->values()->all();
    }

    private function fileName(array $filters, string $ext): string
    {
        $who = $filters['barbero_id'] ? '-'.Str::slug(Barbero::find($filters['barbero_id'])?->user?->name ?? 'barbero') : '';

        return 'reporte-acicalaos'.$who.'-'.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.'.$ext;
    }
}
