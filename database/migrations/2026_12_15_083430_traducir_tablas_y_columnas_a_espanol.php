<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Traduce al español las tablas y columnas propias de la aplicación.
 *
 * Se conservan en inglés las tablas y columnas que el framework espera con ese
 * nombre: notifications, sessions, cache, jobs, password_reset_tokens,
 * personal_access_tokens y las columnas id, email, password, remember_token,
 * email_verified_at, created_at y updated_at.
 *
 * También actualiza los nombres de clase guardados como texto (notificaciones y
 * tokens de la API) y las claves dentro del JSON de las notificaciones.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: array<string, string>}> */
    private array $tables = [
        'users' => ['usuarios', ['avatar_path' => 'ruta_avatar', 'is_active' => 'activo', 'data_consent_at' => 'consentimiento_datos_en']],
        'barbers' => ['barberos', ['user_id' => 'usuario_id', 'years_experience' => 'anios_experiencia', 'photo_path' => 'ruta_foto', 'is_active' => 'activo', 'commission_rate' => 'porcentaje_comision']],
        'services' => ['servicios', ['duration_minutes' => 'duracion_minutos', 'is_active' => 'activo']],
        'barber_service' => ['barbero_servicio', ['barber_id' => 'barbero_id', 'service_id' => 'servicio_id']],
        'schedules' => ['horarios', ['barber_id' => 'barbero_id', 'day_of_week' => 'dia_semana', 'start_time' => 'hora_inicio', 'end_time' => 'hora_fin']],
        'schedule_breaks' => ['descansos_horario', ['schedule_id' => 'horario_id', 'start_time' => 'hora_inicio', 'end_time' => 'hora_fin']],
        'blocked_days' => ['dias_bloqueados', ['barber_id' => 'barbero_id']],
        'appointments' => ['citas', [
            'client_id' => 'cliente_id', 'barber_id' => 'barbero_id', 'service_id' => 'servicio_id',
            'starts_at' => 'inicia_en', 'ends_at' => 'termina_en', 'barber_share' => 'parte_barbero',
            'payout_id' => 'pago_barbero_id', 'cancelled_at' => 'cancelada_en', 'cancelled_by' => 'cancelada_por',
            'cancellation_reason' => 'motivo_cancelacion', 'reminders_sent' => 'recordatorios_enviados',
        ]],
        'barber_payouts' => ['pagos_barberos', [
            'barber_id' => 'barbero_id', 'period_from' => 'periodo_desde', 'period_to' => 'periodo_hasta',
            'appointments_count' => 'total_citas', 'barber_amount' => 'monto_barbero', 'shop_amount' => 'monto_barberia',
            'paid_at' => 'pagado_en', 'created_by' => 'creado_por',
        ]],
        'device_tokens' => ['tokens_dispositivos', ['user_id' => 'usuario_id', 'last_used_at' => 'ultimo_uso_en']],
        'portfolio_items' => ['items_portafolio', ['barber_id' => 'barbero_id', 'image_path' => 'ruta_imagen']],
        'reviews' => ['resenas', ['appointment_id' => 'cita_id', 'client_id' => 'cliente_id', 'barber_id' => 'barbero_id']],
        'product_categories' => ['categorias_productos', ['is_active' => 'activo']],
        'products' => ['productos', ['product_category_id' => 'categoria_producto_id', 'photo_path' => 'ruta_foto', 'min_stock' => 'stock_minimo', 'is_active' => 'activo']],
        'payment_methods' => ['metodos_pago', [
            'is_cash' => 'es_efectivo', 'requires_reference' => 'requiere_referencia', 'is_active' => 'activo',
            'sort_order' => 'orden', 'created_by' => 'creado_por', 'updated_by' => 'actualizado_por',
        ]],
        'inventory_movements' => ['movimientos_inventario', [
            'product_id' => 'producto_id', 'product_code' => 'codigo_producto', 'product_name' => 'nombre_producto',
            'user_id' => 'usuario_id', 'unit_price' => 'precio_unitario', 'payment_method_id' => 'metodo_pago_id',
            'payment_method_name' => 'nombre_metodo_pago', 'payment_reference' => 'referencia_pago', 'stock_after' => 'stock_final',
        ]],
    ];

    /** @var array<string, string> Clases guardadas como texto en la base de datos. */
    private array $classes = [
        'App\Models\User' => 'App\Models\Usuario',
        'App\Notifications\AppointmentBooked' => 'App\Notifications\CitaAgendada',
        'App\Notifications\AppointmentCancelled' => 'App\Notifications\CitaCancelada',
        'App\Notifications\AppointmentReminder' => 'App\Notifications\RecordatorioCita',
        'App\Notifications\AppointmentRescheduled' => 'App\Notifications\CitaReprogramada',
        'App\Notifications\AdminAppointmentActivity' => 'App\Notifications\ActividadCitaAdmin',
    ];

    /** @var array<string, string> Claves dentro del JSON de las notificaciones. */
    private array $notificationKeys = ['appointment_id' => 'cita_id', 'starts_at' => 'inicia_en'];

    public function up(): void
    {
        foreach ($this->tables as $old => [$new, $columns]) {
            $this->renameTable($old, $new, $columns);
        }
        $this->rewriteStoredData($this->classes, $this->notificationKeys);
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables, true) as $old => [$new, $columns]) {
            $this->renameTable($new, $old, array_flip($columns));
        }
        $this->rewriteStoredData(array_flip($this->classes), array_flip($this->notificationKeys));
    }

    /** @param  array<string, string>  $columns */
    private function renameTable(string $from, string $to, array $columns): void
    {
        Schema::rename($from, $to);
        Schema::table($to, function (Blueprint $table) use ($columns) {
            foreach ($columns as $old => $new) {
                $table->renameColumn($old, $new);
            }
        });
    }

    /**
     * @param  array<string, string>  $classes
     * @param  array<string, string>  $keys
     */
    private function rewriteStoredData(array $classes, array $keys): void
    {
        foreach ($classes as $old => $new) {
            DB::table('notifications')->where('type', $old)->update(['type' => $new]);
            DB::table('notifications')->where('notifiable_type', $old)->update(['notifiable_type' => $new]);
            DB::table('personal_access_tokens')->where('tokenable_type', $old)->update(['tokenable_type' => $new]);
        }

        DB::table('notifications')->orderBy('id')->each(function (object $row) use ($keys) {
            $data = json_decode($row->data, true) ?: [];
            $translated = [];
            foreach ($data as $key => $value) {
                $translated[$keys[$key] ?? $key] = $value;
            }
            DB::table('notifications')->where('id', $row->id)->update(['data' => json_encode($translated)]);
        });
    }
};
