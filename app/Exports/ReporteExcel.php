<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Arma el libro de Excel del reporte: una hoja por tema, con formato de moneda y totales. */
class ReporteExcel
{
    private const HEADER_BG = '1A1A1A';   // charcoal

    private const ACCENT = 'B22222';      // rojo barbería

    private const MONEY = '"$"#,##0';

    private const PERCENT = '0.0"%"';

    public function build(array $report, array $filters, string $appName): Spreadsheet
    {
        $book = new Spreadsheet;
        $book->getProperties()->setCreator($appName)->setTitle('Reporte '.$filters['period_label']);
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $s = $report['summary'];
        $sheet = $book->getActiveSheet()->setTitle('Resumen');
        $this->title($sheet, "{$appName} · Reporte", $filters);
        $this->table($sheet, 4, ['Indicador', 'Valor'], [
            ['Ingresos (citas atendidas)', $s['income']],
            ['Citas en el período', $s['appointments']],
            ['Citas atendidas', $s['completed']],
            ['Ticket promedio', $s['avg_ticket']],
            ['Canceladas', $s['cancelled']],
            ['Tasa de cancelación', $s['cancellation_rate']],
            ['No asistieron', $s['no_show']],
            ['Tasa de inasistencia', $s['no_show_rate']],
            ['Dinero perdido por inasistencias', $s['lost_income']],
            ['Clientes atendidos (únicos)', $s['unique_clients']],
            ['Clientes nuevos registrados', $s['new_clients']],
            ['Calificación promedio', $s['rating'] ?? 'Sin calificaciones'],
            ['Número de calificaciones', $s['reviews']],
            ['Ganancia de barberos (comisión)', $s['barber_earnings'] ?? 0],
            ['Ganancia de la barbería', $s['shop_earnings'] ?? 0],
            ['Ventas de productos', $report['products']['summary']['revenue']],
            ['Unidades de producto vendidas', $report['products']['summary']['units_sold']],
        ]);
        foreach ([5, 8, 13, 18, 19, 20] as $r) {
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode(self::MONEY);
        }
        foreach ([10, 12] as $r) {
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode(self::PERCENT);
        }

        $groupLabel = ['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'][$report['income_series']['group']];
        $this->sheet($book, 'Ingresos', "Ingresos por {$groupLabel}", $filters,
            [$groupLabel, 'Cortes', 'Ingresos'],
            array_map(fn ($p) => [$p['label'], $p['cuts'], $p['income']], $report['income_series']['points']),
            money: ['C'], totals: ['B', 'C']);

        $this->sheet($book, 'Barberos', 'Desempeño por barbero', $filters,
            ['Barbero', 'Citas', 'Cortes', 'Ingresos', 'Ticket prom.', 'Canceladas', 'No asistió', 'Calificación', 'Reseñas', 'Horas reservadas', 'Horas disponibles', 'Ocupación'],
            array_map(fn ($b) => [$b['barber'], $b['appointments'], $b['cuts'], $b['income'], $b['avg_ticket'], $b['cancelled'], $b['no_show'], $b['rating'] ?? '—', $b['reviews'], $b['booked_hours'], $b['available_hours'], $b['occupancy']], $report['by_barber']),
            money: ['D', 'E'], percent: ['L'], totals: ['B', 'C', 'D', 'F', 'G', 'I']);

        $this->sheet($book, 'Servicios', 'Servicios más vendidos', $filters,
            ['Servicio', 'Veces', 'Ingresos', '% del total'],
            array_map(fn ($r) => [$r['service'], $r['count'], $r['income'], $r['share']], $report['top_services']),
            money: ['C'], percent: ['D'], totals: ['B', 'C']);

        $this->sheet($book, 'Estados', 'Citas por estado', $filters,
            ['Estado', 'Citas', '% del total', 'Valor'],
            array_map(fn ($r) => [$r['label'], $r['count'], $r['percent'], $r['amount']], $report['by_status']),
            money: ['D'], percent: ['C'], totals: ['B']);

        $this->sheet($book, 'Clientes', 'Clientes frecuentes', $filters,
            ['Cliente', 'Correo', 'Celular', 'Visitas', 'Gastado', 'No asistió', 'Canceló', 'Última visita'],
            array_map(fn ($c) => [$c['name'], $c['email'], $c['phone'], $c['visits'], $c['spent'], $c['no_show'], $c['cancelled'], $c['last_visit']], $report['frequent_clients']),
            money: ['E']);

        $days = $this->sheet($book, 'Días y horas', 'Cortes por día de la semana', $filters,
            ['Día', 'Cortes'],
            array_map(fn ($d) => [$d['label'], $d['count']], $report['by_weekday']));
        $start = 6 + count($report['by_weekday']) + 2;
        $days->setCellValue("A{$start}", 'Cortes por hora del día')->getStyle("A{$start}")->getFont()->setBold(true)->setSize(13);
        $this->table($days, $start + 1, ['Hora', 'Cortes'], array_map(fn ($h) => [$h['label'], $h['count']], $report['by_hour']));

        $r = $report['ratings'];
        $this->sheet($book, 'Calificaciones', 'Calificaciones de clientes · Promedio: '.($r['average'] ?? '—').' ('.$r['count'].' reseñas)', $filters,
            ['Estrellas', 'Reseñas', '%'],
            array_map(fn ($d) => [str_repeat('★', $d['stars']), $d['count'], $d['percent']], $r['distribution']),
            percent: ['C']);

        $products = $report['products'];
        $this->sheet($book, 'Productos', 'Productos vendidos · '.$products['summary']['units_sold'].' unidades', $filters,
            ['Código', 'Producto', 'Unidades', 'Ingresos'],
            array_map(fn ($p) => [$p['code'], $p['product'], $p['units'], $p['revenue']], $products['top_products']),
            money: ['D'], totals: ['C', 'D']);

        $this->sheet($book, 'Vendedores', 'Ventas de productos por vendedor', $filters,
            ['Vendedor', 'Ventas', 'Unidades', 'Ingresos'],
            array_map(fn ($p) => [$p['seller'], $p['sales'], $p['units'], $p['revenue']], $products['by_seller']),
            money: ['D'], totals: ['B', 'C', 'D']);

        $this->sheet($book, 'Movimientos', 'Movimientos de inventario', $filters,
            ['Fecha', 'Código', 'Producto', 'Tipo', 'Motivo', 'Cantidad', 'Precio unit.', 'Total', 'Stock final', 'Registró'],
            array_map(fn ($m) => [$m['date'], $m['code'], $m['product'], $m['type_label'], $m['reason'], $m['quantity'], $m['precio_unitario'], $m['total'], $m['stock_final'], $m['user']], $products['movements']),
            money: ['G', 'H']);

        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function sheet(Spreadsheet $book, string $name, string $title, array $filters, array $headers, array $rows, array $money = [], array $percent = [], array $totals = []): Worksheet
    {
        $sheet = $book->createSheet()->setTitle($name);
        $this->title($sheet, $title, $filters);
        $last = $this->table($sheet, 4, $headers, $rows);

        $first = 5;
        if ($rows && $totals) {
            $totalRow = $last + 1;
            $sheet->setCellValue("A{$totalRow}", 'TOTAL');
            foreach ($totals as $col) {
                $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}{$first}:{$col}{$last})");
            }
            $sheet->getStyle("A{$totalRow}:".$sheet->getHighestColumn().$totalRow)->getFont()->setBold(true);
            $sheet->getStyle("A{$totalRow}:".$sheet->getHighestColumn().$totalRow)->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
            $last = $totalRow;
        }
        foreach ($money as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$last}")->getNumberFormat()->setFormatCode(self::MONEY);
        }
        foreach ($percent as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$last}")->getNumberFormat()->setFormatCode(self::PERCENT);
        }

        return $sheet;
    }

    private function title(Worksheet $sheet, string $title, array $filters): void
    {
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB(self::ACCENT);
        $sheet->setCellValue('A2', 'Período: '.$filters['period_label'].($filters['barber_name'] ? ' · Barbero: '.$filters['barber_name'] : ' · Todos los barberos'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('4A4A4A');
    }

    /** Escribe una tabla con encabezado oscuro y devuelve la última fila usada. */
    private function table(Worksheet $sheet, int $row, array $headers, array $rows): int
    {
        $sheet->fromArray($headers, null, "A{$row}");
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $header = $sheet->getStyle("A{$row}:{$lastCol}{$row}");
        $header->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER_BG);
        $header->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        if (! $rows) {
            $sheet->setCellValue('A'.($row + 1), 'Sin datos en este período');

            return $row + 1;
        }

        $sheet->fromArray($rows, null, 'A'.($row + 1), true);
        $last = $row + count($rows);
        $sheet->getStyle("A{$row}:{$lastCol}{$last}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D9D2C3');
        for ($r = $row + 2; $r <= $last; $r += 2) {
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F5F0E6');
        }
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A'.($row + 1));

        return $last;
    }
}
