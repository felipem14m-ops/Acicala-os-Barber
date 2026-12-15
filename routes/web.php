<?php

/*
|--------------------------------------------------------------------------
| Rutas web (páginas Inertia + Vue)
|--------------------------------------------------------------------------
| Flujo: Ruta -> Controlador -> Servicio -> Modelo -> Página Inertia
| Las páginas están en resources/js/Pages/<nombre del render>.vue
*/

use App\Http\Controllers\Admin;
use App\Http\Controllers\Autenticacion\AutenticacionController;
use App\Http\Controllers\Autenticacion\RecuperarContrasenaController;
use App\Http\Controllers\Barbero;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\PerfilBarberoController;
use App\Http\Controllers\Reservas\CitaController;
use App\Http\Controllers\Reservas\ResenaController;
use App\Http\Controllers\Reservas\ReservaController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('home');

// --- Vitrina pública de barberos (cards + perfil con portafolio) ---
Route::get('/barberos', [PerfilBarberoController::class, 'index'])->name('barbers.index');
Route::get('/barberos/{barber}', [PerfilBarberoController::class, 'show'])->name('barbers.show');

// --- Invitados ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AutenticacionController::class, 'showLogin'])->name('login');
    Route::post('/login', [AutenticacionController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/registro', [AutenticacionController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AutenticacionController::class, 'register'])->middleware('throttle:5,1');

    // Recuperar contraseña
    Route::get('/recuperar-contrasena', [RecuperarContrasenaController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [RecuperarContrasenaController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperarContrasenaController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Política de tratamiento de datos (Ley 1581 de 2012)
Route::inertia('/privacidad', 'Legal/Privacidad')->name('privacy');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AutenticacionController::class, 'logout'])->name('logout');

    // --- Notificaciones internas (todos los roles) ---
    // Mi perfil (foto, nombre y teléfono) para cualquier rol.
    Route::get('/mi-perfil', [CuentaController::class, 'edit'])->name('account.edit');
    Route::put('/mi-perfil', [CuentaController::class, 'update'])->name('account.update');
    Route::post('/mi-perfil/foto', [CuentaController::class, 'updatePhoto'])->middleware('throttle:20,1')->name('account.photo');
    Route::delete('/mi-perfil/foto', [CuentaController::class, 'destroyPhoto'])->name('account.photo.destroy');

    Route::get('/notificaciones', [NotificacionController::class, 'index'])->name('notifications.index');
    Route::get('/notificaciones/recientes', [NotificacionController::class, 'recent'])->name('notifications.recent');
    Route::patch('/notificaciones/leer-todas', [NotificacionController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notificaciones/{id}/remitente', [NotificacionController::class, 'actor'])->name('notifications.actor');
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'markAsRead'])->name('notifications.read');

    // --- Cliente: reservas ---
    Route::get('/reservar', [ReservaController::class, 'create'])->name('booking.create');
    Route::post('/reservar', [ReservaController::class, 'store'])->name('booking.store');
    Route::get('/mis-citas', [CitaController::class, 'index'])->name('appointments.index');
    Route::patch('/citas/{appointment}/reprogramar', [CitaController::class, 'reschedule'])->name('appointments.reschedule');
    Route::patch('/citas/{appointment}/cancelar', [CitaController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/citas/{appointment}/calificar', [ResenaController::class, 'store'])->middleware('throttle:10,1')->name('appointments.review');

    // --- Barbero ---
    Route::middleware(['role:barber', 'barber.profile'])->prefix('barbero')->name('barber.')->group(function () {
        Route::get('/', Barbero\PanelController::class)->name('dashboard');
        Route::get('/agenda', [Barbero\AgendaController::class, 'index'])->name('agenda');
        Route::get('/horario', [Barbero\HorarioController::class, 'edit'])->name('schedule.edit');
        Route::put('/horario', [Barbero\HorarioController::class, 'update'])->name('schedule.update');
        Route::post('/dias-bloqueados', [Barbero\DiaBloqueadoController::class, 'store'])->name('blocked-days.store');
        Route::delete('/dias-bloqueados/{blockedDay}', [Barbero\DiaBloqueadoController::class, 'destroy'])->name('blocked-days.destroy');
        Route::get('/perfil', [Barbero\PerfilController::class, 'edit'])->name('profile.edit');
        // POST (no PUT) porque lleva archivos: multipart solo funciona bien con POST.
        Route::post('/perfil', [Barbero\PerfilController::class, 'update'])->name('profile.update');
        Route::post('/portafolio', [Barbero\PortafolioController::class, 'store'])->middleware('throttle:20,1')->name('portfolio.store');
        Route::delete('/portafolio/{item}', [Barbero\PortafolioController::class, 'destroy'])->name('portfolio.destroy');
        Route::get('/ganancias', Barbero\GananciasController::class)->name('earnings');
        Route::get('/productos', [Barbero\VentaProductoController::class, 'index'])->name('products.index');
        Route::post('/ventas', [Barbero\VentaProductoController::class, 'store'])->middleware('throttle:60,1')->name('sales.store');
        Route::get('/reportes', [Admin\ReporteController::class, 'index'])->name('reports.index');
        Route::get('/reportes/pdf', [Admin\ReporteController::class, 'pdf'])->middleware('throttle:20,1')->name('reports.pdf');
        Route::get('/reportes/excel', [Admin\ReporteController::class, 'excel'])->middleware('throttle:20,1')->name('reports.excel');
    });

    // Barbero asignado o admin (lo valida la policy).
    Route::patch('/citas/{appointment}/estado', Barbero\EstadoCitaController::class)->name('appointments.status');

    // --- Administrador ---
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\PanelController::class)->name('dashboard');
        Route::resource('servicios', Admin\ServicioController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['servicios' => 'service'])->names('services');
        // Usuarios
        Route::get('/usuarios', [Admin\UsuarioController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [Admin\UsuarioController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [Admin\UsuarioController::class, 'update'])->name('users.update');
        Route::patch('/usuarios/{user}/estado', [Admin\UsuarioController::class, 'toggle'])->name('users.toggle');
        Route::delete('/usuarios/{user}', [Admin\UsuarioController::class, 'destroy'])->name('users.destroy');

        // Pagos a barberos
        Route::get('/pagos', [Admin\PagoController::class, 'index'])->name('payments.index');
        Route::post('/pagos', [Admin\PagoController::class, 'store'])->middleware('throttle:30,1')->name('payments.store');
        Route::delete('/pagos/{payout}', [Admin\PagoController::class, 'destroy'])->name('payments.destroy');
        Route::patch('/barberos/{barber}/comision', [Admin\PagoController::class, 'commission'])->name('barbers.commission');

        // Reportes
        Route::get('/reportes', [Admin\ReporteController::class, 'index'])->name('reports.index');
        Route::get('/reportes/pdf', [Admin\ReporteController::class, 'pdf'])->middleware('throttle:20,1')->name('reports.pdf');
        Route::get('/reportes/excel', [Admin\ReporteController::class, 'excel'])->middleware('throttle:20,1')->name('reports.excel');

        // Productos e inventario
        Route::get('/productos', [Admin\ProductoController::class, 'index'])->name('products.index');
        Route::post('/productos', [Admin\ProductoController::class, 'store'])->name('products.store');
        Route::put('/productos/{product}', [Admin\ProductoController::class, 'update'])->name('products.update');
        Route::delete('/productos/{product}', [Admin\ProductoController::class, 'destroy'])->name('products.destroy');
        Route::post('/categorias', [Admin\CategoriaProductoController::class, 'store'])->name('categories.store');
        Route::put('/categorias/{category}', [Admin\CategoriaProductoController::class, 'update'])->name('categories.update');
        Route::delete('/categorias/{category}', [Admin\CategoriaProductoController::class, 'destroy'])->name('categories.destroy');
        Route::post('/metodos-pago', [Admin\MetodoPagoController::class, 'store'])->name('payment-methods.store');
        Route::put('/metodos-pago/{paymentMethod}', [Admin\MetodoPagoController::class, 'update'])->name('payment-methods.update');
        Route::patch('/metodos-pago/{paymentMethod}/estado', [Admin\MetodoPagoController::class, 'toggle'])->name('payment-methods.toggle');
        Route::delete('/metodos-pago/{paymentMethod}', [Admin\MetodoPagoController::class, 'destroy'])->name('payment-methods.destroy');
        Route::post('/inventario/movimientos', [Admin\MovimientoInventarioController::class, 'store'])->middleware('throttle:60,1')->name('movements.store');

        Route::resource('barberos', Admin\BarberoController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['barberos' => 'barber'])->names('barbers');
    });
});
