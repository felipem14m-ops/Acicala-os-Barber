<?php

namespace App\Enums;

/** Motivo del movimiento; cada motivo implica si es entrada o salida. */
enum MotivoMovimiento: string
{
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Return = 'return';
    case Sale = 'sale';
    case Loss = 'loss';

    public function type(): TipoMovimiento
    {
        return match ($this) {
            self::Initial, self::Purchase, self::Return => TipoMovimiento::In,
            self::Sale, self::Loss => TipoMovimiento::Out,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Stock inicial',
            self::Purchase => 'Compra a proveedor',
            self::Return => 'Devolución de cliente',
            self::Sale => 'Venta',
            self::Loss => 'Merma / daño',
        };
    }

    /**
     * Motivos que el admin puede elegir al registrar un movimiento.
     *
     * @return array<int, array{value: string, label: string, type: string}>
     */
    public static function options(): array
    {
        return collect([self::Sale, self::Purchase, self::Return, self::Loss])
            ->map(fn (self $reason) => ['value' => $reason->value, 'label' => $reason->label(), 'type' => $reason->type()->value])
            ->all();
    }
}
