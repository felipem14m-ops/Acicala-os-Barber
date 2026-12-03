# Barbería · App de citas

Laravel 13 + Inertia 3 + Vue 3 + Tailwind 4 + Sanctum. La web usa Inertia (sin recargas completas) y la API REST `api/v1` queda lista para la app Flutter.

## Arrancar en local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed       # SQLite por defecto (database/database.sqlite)
composer run dev                 # servidor + cola + vite
```

Usuarios de prueba (contraseña `password`):

| Rol     | Correo                 |
|---------|------------------------|
| Admin   | admin@barberia.test    |
| Barbero | carlos@barberia.test, juan@barberia.test |
| Cliente | cliente@barberia.test  |

**MySQL / PostgreSQL:** cambia `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env` y vuelve a ejecutar `php artisan migrate --seed`.

**En producción:** `php artisan queue:work` (las notificaciones van en cola) y el cron `* * * * * php artisan schedule:run` (recordatorios cada 5 min).

## Cómo seguir una petición (MVC trazable)

```
routes/web.php  ->  Controller  ->  Service (reglas)  ->  Model  ->  Inertia::render('Página')  ->  resources/js/Pages/Página.vue
routes/api.php  ->  Api\V1\Controller  ->  mismo Service  ->  Model  ->  API Resource (JSON)
```

`php artisan route:list --except-vendor` muestra todas las rutas con su controlador.

| Carpeta | Qué hay |
|---|---|
| `app/Services/AvailabilityService.php` | Cálculo de horarios libres (horario − descansos − días bloqueados − citas, según la duración del servicio) |
| `app/Services/BookingService.php` | Reservar, reprogramar, cancelar, marcar atendida/no asistió. Bloquea al barbero en una transacción para que dos reservas simultáneas no se crucen |
| `app/Http/Requests` | Validación (Form Requests) |
| `app/Policies/AppointmentPolicy.php` | Quién puede ver/cancelar/marcar cada cita |
| `app/Http/Middleware/EnsureUserHasRole.php` | `role:admin`, `role:barber` en rutas |
| `app/Http/Resources` | Forma del JSON (se usa en web y API) |
| `app/Notifications` | Notificaciones: base de datos (campana web), FCM (push Flutter) y WhatsApp |
| `app/Console/Commands/SendAppointmentReminders.php` | Recordatorios 24 h y 1 h antes |
| `config/barberia.php` | Reglas: intervalo de horarios, límite de cancelación, anticipación, días a futuro |
| `resources/js/Pages` | Páginas Vue (una por `Inertia::render`) |

## Reglas de negocio

- Sin citas cruzadas: se valida al reservar y al reprogramar, dentro de una transacción con bloqueo.
- Los horarios se generan cada 15 min (`BARBERIA_SLOT_INTERVAL`) y el servicio completo debe caber.
- El cliente puede cancelar/reprogramar hasta 2 h antes (`BARBERIA_CANCELLATION_LIMIT_HOURS`); barbero y admin siempre.
- Reserva con mínimo 30 min de anticipación y hasta 30 días a futuro.

## Notificaciones

- **Web:** canal `database`, contador en la campana y página `/notificaciones`.
- **Push (Flutter):** la app registra su token en `POST /api/v1/devices`. `FcmChannel` está listo para conectarse a Firebase (`FCM_ENABLED=true`).
- **WhatsApp:** `WhatsAppChannel` usa WhatsApp Cloud API (`WHATSAPP_ENABLED`, `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`). Apagado, escribe el mensaje en el log.

## API para Flutter (resumen)

```
POST  /api/v1/auth/register | /auth/login     -> { token, user }
GET   /api/v1/services
GET   /api/v1/barbers?service_id=
GET   /api/v1/barbers/{id}/availability?service_id=&date=YYYY-MM-DD
GET   /api/v1/appointments            (auth)  ?scope=upcoming
POST  /api/v1/appointments            (auth)  { service_id, barber_id, starts_at }
PATCH /api/v1/appointments/{id}/reschedule | /cancel | /status
GET   /api/v1/barber/agenda?view=day|week&date=
GET   /api/v1/notifications · POST /api/v1/devices
```

Header: `Authorization: Bearer <token>` y `Accept: application/json`.

## Paleta (en `resources/css/app.css`)

`charcoal #1A1A1A` · `barber #B22222` · `steel #1F4E79` · `cream #F5F0E6` · `graphite #4A4A4A` → clases como `bg-charcoal`, `bg-barber`, `text-steel`, `bg-cream`, `text-graphite`.

## Pruebas

```bash
php artisan test
```
