<?php

use Illuminate\Support\Facades\Schedule;

// Requiere en el servidor: * * * * * php artisan schedule:run
Schedule::command('appointments:send-reminders')->everyFiveMinutes()->withoutOverlapping();
