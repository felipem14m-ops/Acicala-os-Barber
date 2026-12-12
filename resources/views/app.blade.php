<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        {{-- viewport-fit=cover: ocupa toda la pantalla del iPhone (notch / Dynamic Island) usando safe-area --}}
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#040806">
        <meta name="description" content="Acicalao's Barber: reserva tu corte, elige tu barbero y mira su portafolio.">
        {{-- Instalable en el iPhone (Agregar a pantalla de inicio) --}}
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Acicalao's">
        <meta name="format-detection" content="telephone=no">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/images/acicalaos-icon.png">
        <title inertia>{{ config('app.name') }}</title>
        <link rel="icon" type="image/png" href="/images/acicalaos-icon.png">
        @routes
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="bg-ink text-fg antialiased">
        @inertia
    </body>
</html>
