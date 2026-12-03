<?php

return [
    // Granularidad con la que se ofrecen horarios (minutos).
    'slot_interval' => (int) env('BARBERIA_SLOT_INTERVAL', 15),

    // Horas mínimas de anticipación para cancelar o reprogramar (clientes).
    'cancellation_limit_hours' => (int) env('BARBERIA_CANCELLATION_LIMIT_HOURS', 2),

    // Minutos mínimos de anticipación para reservar.
    'min_booking_notice_minutes' => (int) env('BARBERIA_MIN_NOTICE_MINUTES', 30),

    // Cuántos días hacia adelante se puede reservar.
    'booking_horizon_days' => (int) env('BARBERIA_BOOKING_HORIZON_DAYS', 30),

    // Recordatorios: minutos antes de la cita.
    'reminders' => [24 * 60, 60],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    ],

    'fcm' => [
        'enabled' => (bool) env('FCM_ENABLED', false),
        'credentials' => env('FCM_CREDENTIALS'),
    ],
];
