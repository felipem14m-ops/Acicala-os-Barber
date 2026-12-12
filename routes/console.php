<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

// Wasmer: copia al volumen persistente las fotos que vienen en el paquete (solo las que falten).
Artisan::command('storage:sincronizar-volumen', function () {
    $origen = storage_path('app/public');
    $destino = config('filesystems.disks.public.root');

    if (realpath($origen) === realpath($destino) || ! File::isDirectory($origen)) {
        return $this->info('Nada que sincronizar.');
    }

    $copiadas = 0;
    foreach (File::allFiles($origen) as $archivo) {
        $ruta = $destino.'/'.str_replace('\\', '/', $archivo->getRelativePathname());
        if (! File::exists($ruta)) {
            File::ensureDirectoryExists(dirname($ruta));
            File::copy($archivo->getPathname(), $ruta);
            $copiadas++;
        }
    }

    $this->info("Fotos copiadas al volumen: {$copiadas}");
})->purpose('Copia las fotos del paquete al volumen de Wasmer');

// Requiere en el servidor: * * * * * php artisan schedule:run
Schedule::command('appointments:send-reminders')->everyFiveMinutes()->withoutOverlapping();
