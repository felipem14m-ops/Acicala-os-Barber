<?php

/*
|--------------------------------------------------------------------------
| Rutas web (páginas Inertia + Vue)
|--------------------------------------------------------------------------
| Flujo: Ruta -> Controlador -> Servicio -> Modelo -> Página Inertia
| Las páginas están en resources/js/Pages/<nombre del render>.vue
*/

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Barber;
use App\Http\Controllers\BarberProfileController;
use App\Http\Controllers\Booking\AppointmentController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\ReviewController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// --- Vitrina pública de barberos (cards + perfil con portafolio) ---
Route::get('/barberos', [BarberProfileController::class, 'index'])->name('barbers.index');
Route::get('/barberos/{barber}', [BarberProfileController::class, 'show'])->name('barbers.show');

// --- Invitados ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:5,1');

    // Recuperar contraseña
    Route::get('/recuperar-contrasena', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Política de tratamiento de datos (Ley 1581 de 2012)
Route::inertia('/privacidad', 'Legal/Privacy')->name('privacy');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // --- Notificaciones internas (todos los roles) ---
    // Mi perfil (foto, nombre y teléfono) para cualquier rol.
    Route::get('/mi-perfil', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/mi-perfil', [AccountController::class, 'update'])->name('account.update');
    Route::post('/mi-perfil/foto', [AccountController::class, 'updatePhoto'])->middleware('throttle:20,1')->name('account.photo');
    Route::delete('/mi-perfil/foto', [AccountController::class, 'destroyPhoto'])->name('account.photo.destroy');

    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notificaciones/recientes', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::patch('/notificaciones/leer-todas', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/notificaciones/{id}/remitente', [NotificationController::class, 'actor'])->name('notifications.actor');
    Route::patch('/notificaciones/{id}/leer', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // --- Cliente: reservas ---
    Route::get('/reservar', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/reservar', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/mis-citas', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/citas/{appointment}/reprogramar', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
    Route::patch('/citas/{appointment}/cancelar', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/citas/{appointment}/calificar', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('appointments.review');

    // --- Barbero ---
    Route::middleware(['role:barber', 'barber.profile'])->prefix('barbero')->name('barber.')->group(function () {
        Route::get('/', Barber\DashboardController::class)->name('dashboard');
        Route::get('/agenda', [Barber\AgendaController::class, 'index'])->name('agenda');
        Route::get('/horario', [Barber\ScheduleController::class, 'edit'])->name('schedule.edit');
        Route::put('/horario', [Barber\ScheduleController::class, 'update'])->name('schedule.update');
        Route::post('/dias-bloqueados', [Barber\BlockedDayController::class, 'store'])->name('blocked-days.store');
        Route::delete('/dias-bloqueados/{blockedDay}', [Barber\BlockedDayController::class, 'destroy'])->name('blocked-days.destroy');
        Route::get('/perfil', [Barber\ProfileController::class, 'edit'])->name('profile.edit');
        // POST (no PUT) porque lleva archivos: multipart solo funciona bien con POST.
        Route::post('/perfil', [Barber\ProfileController::class, 'update'])->name('profile.update');
        Route::post('/portafolio', [Barber\PortfolioController::class, 'store'])->middleware('throttle:20,1')->name('portfolio.store');
        Route::delete('/portafolio/{item}', [Barber\PortfolioController::class, 'destroy'])->name('portfolio.destroy');
        Route::get('/ganancias', Barber\EarningsController::class)->name('earnings');
        Route::get('/productos', [Barber\ProductSaleController::class, 'index'])->name('products.index');
        Route::post('/ventas', [Barber\ProductSaleController::class, 'store'])->middleware('throttle:60,1')->name('sales.store');
        Route::get('/reportes', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reportes/pdf', [Admin\ReportController::class, 'pdf'])->middleware('throttle:20,1')->name('reports.pdf');
        Route::get('/reportes/excel', [Admin\ReportController::class, 'excel'])->middleware('throttle:20,1')->name('reports.excel');
    });

    // Barbero asignado o admin (lo valida la policy).
    Route::patch('/citas/{appointment}/estado', Barber\AppointmentStatusController::class)->name('appointments.status');

    // --- Administrador ---
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('servicios', Admin\ServiceController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['servicios' => 'service'])->names('services');
        // Usuarios
        Route::get('/usuarios', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::patch('/usuarios/{user}/estado', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::delete('/usuarios/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

        // Pagos a barberos
        Route::get('/pagos', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/pagos', [Admin\PaymentController::class, 'store'])->middleware('throttle:30,1')->name('payments.store');
        Route::delete('/pagos/{payout}', [Admin\PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::patch('/barberos/{barber}/comision', [Admin\PaymentController::class, 'commission'])->name('barbers.commission');

        // Reportes
        Route::get('/reportes', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reportes/pdf', [Admin\ReportController::class, 'pdf'])->middleware('throttle:20,1')->name('reports.pdf');
        Route::get('/reportes/excel', [Admin\ReportController::class, 'excel'])->middleware('throttle:20,1')->name('reports.excel');

        // Productos e inventario
        Route::get('/productos', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::post('/productos', [Admin\ProductController::class, 'store'])->name('products.store');
        Route::put('/productos/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
        Route::delete('/productos/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/categorias', [Admin\ProductCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categorias/{category}', [Admin\ProductCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categorias/{category}', [Admin\ProductCategoryController::class, 'destroy'])->name('categories.destroy');
        Route::post('/metodos-pago', [Admin\PaymentMethodController::class, 'store'])->name('payment-methods.store');
        Route::put('/metodos-pago/{paymentMethod}', [Admin\PaymentMethodController::class, 'update'])->name('payment-methods.update');
        Route::patch('/metodos-pago/{paymentMethod}/estado', [Admin\PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
        Route::delete('/metodos-pago/{paymentMethod}', [Admin\PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');
        Route::post('/inventario/movimientos', [Admin\InventoryMovementController::class, 'store'])->middleware('throttle:60,1')->name('movements.store');

        Route::resource('barberos', Admin\BarberController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['barberos' => 'barber'])->names('barbers');
    });
});
