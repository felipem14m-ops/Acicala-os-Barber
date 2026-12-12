@php
    $money = fn ($v) => '$ ' . number_format((int) $v, 0, ',', '.');
    $pct = fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
    $s = $report['summary'];
    $maxIncome = max(1, collect($report['income_series']['points'])->max('income'));
    $groupLabel = ['day' => 'día', 'week' => 'semana', 'month' => 'mes'][$report['income_series']['group']];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte {{ $filters['period_label'] }}</title>
    <style>
        @page { margin: 28px 32px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #06130b; }
        h1 { font-size: 20px; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 2px solid #16a34a; }
        .muted { color: #4A4A4A; }
        .header { background: #06130b; color: #fff; padding: 14px 16px; border-radius: 8px; }
        .header .muted { color: #c9c9c9; }
        .pole { height: 5px; background: #16a34a; margin-top: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #06130b; color: #fff; text-align: left; padding: 5px 6px; font-size: 9px; }
        td { padding: 4px 6px; border-bottom: 1px solid #d7e8dd; }
        tr:nth-child(even) td { background: #f0f7f2; }
        .num { text-align: right; white-space: nowrap; }
        .kpis td { border: none; background: none !important; padding: 4px; width: 25%; }
        .kpi { border: 1px solid #d7e8dd; border-radius: 6px; padding: 8px; }
        .kpi .v { font-size: 15px; font-weight: bold; }
        .kpi .v.red { color: #16a34a; }
        .bar { background: #16a34a; height: 9px; }
        .bar.steel { background: #0b3d26; }
        .total td { font-weight: bold; border-top: 2px solid #06130b; background: #fff !important; }
        .two td.col { width: 50%; vertical-align: top; border: none; background: none !important; padding: 0 6px 0 0; }
        .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #4A4A4A; text-align: center; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
<div class="footer">{{ $appName }} · Reporte generado el {{ $generatedAt }} · Documento confidencial</div>

<div class="header">
    <h1>{{ $appName }} · Reporte de gestión</h1>
    <div class="muted">Período: {{ $filters['period_label'] }} · {{ $filters['barber_name'] ? 'Barbero: ' . $filters['barber_name'] : 'Todos los barberos' }}</div>
    <div class="pole"></div>
</div>

<h2>Resumen</h2>
<table class="kpis">
    <tr>
        <td><div class="kpi"><div class="muted">Ingresos</div><div class="v red">{{ $money($s['income']) }}</div></div></td>
        <td><div class="kpi"><div class="muted">Citas atendidas</div><div class="v">{{ $s['completed'] }} / {{ $s['appointments'] }}</div></div></td>
        <td><div class="kpi"><div class="muted">Ticket promedio</div><div class="v">{{ $money($s['avg_ticket']) }}</div></div></td>
        <td><div class="kpi"><div class="muted">Calificación</div><div class="v">{{ $s['rating'] ? $s['rating'] . ' ★' : '—' }}</div><div class="muted">{{ $s['reviews'] }} reseñas</div></div></td>
    </tr>
    <tr>
        <td><div class="kpi"><div class="muted">Cancelaciones</div><div class="v">{{ $s['cancelled'] }}</div><div class="muted">{{ $pct($s['cancellation_rate']) }} de las citas</div></div></td>
        <td><div class="kpi"><div class="muted">No asistieron</div><div class="v">{{ $s['no_show'] }}</div><div class="muted">{{ $pct($s['no_show_rate']) }} · {{ $money($s['lost_income']) }} perdidos</div></div></td>
        <td><div class="kpi"><div class="muted">Clientes atendidos</div><div class="v">{{ $s['unique_clients'] }}</div></div></td>
        <td><div class="kpi"><div class="muted">Clientes nuevos</div><div class="v">{{ $s['new_clients'] }}</div></div></td>
    </tr>
    <tr>
        <td colspan="2"><div class="kpi"><div class="muted">{{ ($scope ?? 'admin') === 'barber' ? 'Tu ganancia' : 'Ganancia de los barberos' }}</div><div class="v">{{ $money($s['barber_earnings'] ?? 0) }}</div></div></td>
        <td colspan="2"><div class="kpi"><div class="muted">Para la barbería</div><div class="v">{{ $money($s['shop_earnings'] ?? 0) }}</div></div></td>
    </tr>
</table>

<h2>Ingresos por {{ $groupLabel }}</h2>
<table>
    <tr><th>Período</th><th class="num">Cortes</th><th class="num">Ingresos</th><th style="width:45%"></th></tr>
    @foreach ($report['income_series']['points'] as $p)
        @continue(count($report['income_series']['points']) > 20 && $p['income'] === 0)
        <tr>
            <td>{{ $p['label'] }}</td>
            <td class="num">{{ $p['cuts'] }}</td>
            <td class="num">{{ $money($p['income']) }}</td>
            <td>@if ($p['income'])<div class="bar" style="width: {{ round($p['income'] / $maxIncome * 100) }}%"></div>@endif</td>
        </tr>
    @endforeach
    <tr class="total"><td>Total</td><td class="num">{{ $s['completed'] }}</td><td class="num">{{ $money($s['income']) }}</td><td></td></tr>
</table>

<h2>Desempeño por barbero</h2>
<table>
    <tr><th>Barbero</th><th class="num">Cortes</th><th class="num">Ingresos</th><th class="num">Ticket</th><th class="num">Cancel.</th><th class="num">No asistió</th><th class="num">Calif.</th><th class="num">Ocupación</th></tr>
    @forelse ($report['by_barber'] as $b)
        <tr>
            <td>{{ $b['barber'] }}</td>
            <td class="num">{{ $b['cuts'] }}</td>
            <td class="num">{{ $money($b['income']) }}</td>
            <td class="num">{{ $money($b['avg_ticket']) }}</td>
            <td class="num">{{ $b['cancelled'] }}</td>
            <td class="num">{{ $b['no_show'] }}</td>
            <td class="num">{{ $b['rating'] ? $b['rating'] . ' ★ (' . $b['reviews'] . ')' : '—' }}</td>
            <td class="num">{{ $pct($b['occupancy']) }} <span class="muted">({{ number_format($b['booked_hours'], 1, ',', '.') }} de {{ number_format($b['available_hours'], 0, ',', '.') }} h)</span></td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">Sin datos.</td></tr>
    @endforelse
</table>

<table class="two" style="margin-top: 6px;">
    <tr>
        <td class="col">
            <h2>Servicios más vendidos</h2>
            <table>
                <tr><th>Servicio</th><th class="num">Veces</th><th class="num">Ingresos</th><th class="num">%</th></tr>
                @forelse ($report['top_services'] as $r)
                    <tr><td>{{ $r['service'] }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $money($r['income']) }}</td><td class="num">{{ $pct($r['share']) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Sin datos.</td></tr>
                @endforelse
            </table>
        </td>
        <td class="col">
            <h2>Citas por estado</h2>
            <table>
                <tr><th>Estado</th><th class="num">Citas</th><th class="num">%</th><th class="num">Valor</th></tr>
                @foreach ($report['by_status'] as $r)
                    <tr><td>{{ $r['label'] }}</td><td class="num">{{ $r['count'] }}</td><td class="num">{{ $pct($r['percent']) }}</td><td class="num">{{ $money($r['amount']) }}</td></tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

<div class="page-break"></div>

<h2>Clientes frecuentes</h2>
<table>
    <tr><th>Cliente</th><th>Celular</th><th class="num">Visitas</th><th class="num">Gastado</th><th class="num">No asistió</th><th class="num">Canceló</th><th class="num">Última visita</th></tr>
    @forelse ($report['frequent_clients'] as $c)
        <tr>
            <td>{{ $c['name'] }}</td><td>{{ $c['phone'] }}</td><td class="num">{{ $c['visits'] }}</td><td class="num">{{ $money($c['spent']) }}</td>
            <td class="num">{{ $c['no_show'] }}</td><td class="num">{{ $c['cancelled'] }}</td>
            <td class="num">{{ $c['last_visit'] ? \Illuminate\Support\Carbon::parse($c['last_visit'])->format('d/m/Y') : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">Sin datos.</td></tr>
    @endforelse
</table>

@php
    $maxDay = max(1, collect($report['by_weekday'])->max('count'));
    $maxHour = max(1, collect($report['by_hour'])->max('count') ?? 0);
@endphp
<table class="two" style="margin-top: 6px;">
    <tr>
        <td class="col">
            <h2>Cortes por día de la semana</h2>
            <table>
                @foreach ($report['by_weekday'] as $d)
                    <tr><td style="width:28%">{{ $d['label'] }}</td><td class="num" style="width:12%">{{ $d['count'] }}</td><td>@if ($d['count'])<div class="bar steel" style="width: {{ round($d['count'] / $maxDay * 100) }}%"></div>@endif</td></tr>
                @endforeach
            </table>
        </td>
        <td class="col">
            <h2>Horas pico</h2>
            <table>
                @forelse ($report['by_hour'] as $h)
                    <tr><td style="width:28%">{{ $h['label'] }}</td><td class="num" style="width:12%">{{ $h['count'] }}</td><td>@if ($h['count'])<div class="bar steel" style="width: {{ round($h['count'] / $maxHour * 100) }}%"></div>@endif</td></tr>
                @empty
                    <tr><td class="muted">Sin datos.</td></tr>
                @endforelse
            </table>
        </td>
    </tr>
</table>

@php $products = $report['products']; @endphp
<div class="page-break"></div>
<h2>Ventas de productos</h2>
<table class="kpis">
    <tr>
        <td><div class="kpi"><div class="muted">Ingresos por productos</div><div class="v red">{{ $money($products['summary']['revenue']) }}</div></div></td>
        <td><div class="kpi"><div class="muted">Ventas registradas</div><div class="v">{{ $products['summary']['sales'] }}</div></div></td>
        <td><div class="kpi"><div class="muted">Unidades vendidas</div><div class="v">{{ $products['summary']['units_sold'] }}</div></div></td>
        <td><div class="kpi"><div class="muted">Unidades que entraron</div><div class="v">{{ $products['summary']['units_in'] }}</div></div></td>
    </tr>
</table>
<table class="two" style="margin-top: 6px;">
    <tr>
        <td class="col">
            <h2>Productos más vendidos</h2>
            <table>
                <tr><th>Producto</th><th class="num">Unid.</th><th class="num">Ingresos</th></tr>
                @forelse ($products['top_products'] as $p)
                    <tr><td>{{ $p['code'] }} · {{ $p['product'] }}</td><td class="num">{{ $p['units'] }}</td><td class="num">{{ $money($p['revenue']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Sin ventas.</td></tr>
                @endforelse
            </table>
        </td>
        <td class="col">
            <h2>Ventas por vendedor</h2>
            <table>
                <tr><th>Vendedor</th><th class="num">Ventas</th><th class="num">Unid.</th><th class="num">Ingresos</th></tr>
                @forelse ($products['by_seller'] as $p)
                    <tr><td>{{ $p['seller'] }}</td><td class="num">{{ $p['sales'] }}</td><td class="num">{{ $p['units'] }}</td><td class="num">{{ $money($p['revenue']) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Sin ventas.</td></tr>
                @endforelse
            </table>
        </td>
    </tr>
</table>

<h2>Movimientos de inventario</h2>
<table>
    <tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Motivo</th><th class="num">Cant.</th><th class="num">Total</th><th class="num">Stock</th><th>Registró</th></tr>
    @forelse (array_slice($products['movements'], -150) as $m)
        <tr>
            <td>{{ $m['date'] }}</td><td>{{ $m['code'] }} · {{ $m['product'] }}</td><td>{{ $m['type_label'] }}</td><td>{{ $m['reason'] }}</td>
            <td class="num">{{ $m['type'] === 'in' ? '+' : '−' }}{{ $m['quantity'] }}</td><td class="num">{{ $m['total'] ? $money($m['total']) : '—' }}</td>
            <td class="num">{{ $m['stock_after'] }}</td><td>{{ $m['user'] ?? '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">Sin movimientos en este período.</td></tr>
    @endforelse
</table>
@if (count($products['movements']) > 150)
    <p class="muted">Se muestran los últimos 150 de {{ count($products['movements']) }} movimientos. El Excel incluye todos.</p>
@endif

<h2>Calificaciones de clientes</h2>
<p>Promedio: <strong>{{ $report['ratings']['average'] ? $report['ratings']['average'] . ' de 5' : 'sin calificaciones' }}</strong> · {{ $report['ratings']['count'] }} reseñas</p>
<table style="width: 60%;">
    @foreach ($report['ratings']['distribution'] as $d)
        <tr><td style="width:25%">{{ $d['stars'] }} estrellas</td><td class="num" style="width:15%">{{ $d['count'] }}</td><td>@if ($d['count'])<div class="bar" style="width: {{ $d['percent'] }}%"></div>@endif</td></tr>
    @endforeach
</table>
</body>
</html>
