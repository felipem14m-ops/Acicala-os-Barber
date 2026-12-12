<script setup>
import { Head, Link } from '@inertiajs/vue3';

const sections = [
    {
        title: '1. Responsable del tratamiento',
        body: ["Acicalao's Barber es responsable del tratamiento de los datos personales que entregas al crear tu cuenta y reservar citas, conforme a la Ley 1581 de 2012 y el Decreto 1377 de 2013."],
    },
    {
        title: '2. Datos que recolectamos',
        body: ['Nombre, correo electrónico, número de celular, foto de perfil (opcional), historial de citas, calificaciones y compras de productos en el local.'],
    },
    {
        title: '3. Finalidades',
        body: [
            'Crear y administrar tu cuenta; agendar, confirmar, reprogramar o cancelar citas; enviarte recordatorios y avisos por WhatsApp o correo; atender solicitudes; y generar estadísticas internas del negocio.',
            'No vendemos ni cedemos tus datos a terceros con fines comerciales.',
        ],
    },
    {
        title: '4. Tus derechos',
        body: [
            'Como titular puedes conocer, actualizar y rectificar tus datos; solicitar prueba de la autorización; ser informado del uso que se les da; revocar la autorización o pedir la supresión cuando no exista un deber legal de conservarlos; y presentar quejas ante la Superintendencia de Industria y Comercio.',
            'Puedes actualizar tus datos en cualquier momento desde "Mi cuenta" o escribirnos para ejercer cualquiera de estos derechos.',
        ],
    },
    {
        title: '5. Seguridad',
        body: [
            'Las contraseñas se almacenan cifradas con un algoritmo de hash irreversible (bcrypt); nadie, ni siquiera el personal de la barbería, puede verlas.',
            'Aplicamos bloqueo temporal ante intentos de acceso repetidos, enlaces de recuperación de un solo uso con vencimiento y conexiones cifradas (HTTPS).',
        ],
    },
    {
        title: '6. Vigencia',
        body: ['Tus datos se conservan mientras tengas una cuenta activa o mientras sea necesario para cumplir obligaciones legales. Esta política puede actualizarse; publicaremos cualquier cambio en esta página.'],
    },
];
</script>

<template>
    <Head title="Política de privacidad" />
    <div class="mx-auto max-w-3xl">
        <p class="overline-label">Ley 1581 de 2012</p>
        <h1 class="page-title mt-2">Política de tratamiento de datos personales</h1>
        <p class="mt-2 text-sm text-graphite">Última actualización: 12 de diciembre de 2026</p>

        <div class="card mt-8 space-y-7">
            <section v-for="s in sections" :key="s.title">
                <h2 class="font-semibold text-fg">{{ s.title }}</h2>
                <p v-for="(b, i) in s.body" :key="i" class="mt-2 text-sm leading-relaxed text-muted">{{ b }}</p>
            </section>
        </div>

        <p class="mt-6 text-center text-sm"><Link :href="route('home')" class="link">← Volver al inicio</Link></p>
    </div>
</template>
