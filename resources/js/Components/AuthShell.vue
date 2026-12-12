<script setup>
import { Link } from '@inertiajs/vue3';
import logo from '../../images/brand/logo.webp';
import mural from '../../images/brand/mural.webp';

/**
 * Pantalla de acceso: mural a la izquierda y formulario de vidrio a la derecha.
 * En escritorio todo cabe en una pantalla (sin scroll): el formulario se compacta según la altura.
 */
defineProps({ eyebrow: String, quote: String, title: String, subtitle: String, wide: Boolean });
</script>

<template>
    <div class="relative grid min-h-[100svh] lg:grid-cols-2">
        <!-- Mural -->
        <aside class="relative hidden overflow-hidden lg:sticky lg:top-0 lg:block lg:h-[100svh]">
            <!-- El zoom va en el contenedor: v-parallax ya controla el transform de la imagen. -->
            <div class="auth-mural absolute inset-0">
                <img v-parallax="{ speed: 0.08, scale: 0.0002 }" :src="mural" alt="" class="absolute inset-0 size-full scale-110 object-cover" />
            </div>
            <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/40 to-ink/10" />
            <div class="absolute inset-0 bg-gradient-to-r from-transparent to-ink" />
            <div class="absolute inset-x-0 bottom-0 p-14">
                <p v-reveal class="eyebrow">{{ eyebrow }}</p>
                <p v-inview class="display mt-3 max-w-md text-8xl">
                    <span v-for="(line, i) in quote?.split('\n')" :key="line" class="line-mask" :style="{ '--line-delay': `${350 + i * 140}ms` }">
                        <span>{{ line }}</span>
                    </span>
                </p>
            </div>
        </aside>

        <!-- Formulario -->
        <section class="safe-x-wide relative flex items-center justify-center pt-[calc(5.5rem+env(safe-area-inset-top,0px))] pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))] lg:h-[100svh] lg:pt-[calc(5rem+env(safe-area-inset-top,0px))] lg:pb-4">
            <img :src="mural" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-20 lg:hidden" aria-hidden="true" />
            <div class="auth-glow pointer-events-none absolute top-1/4 left-1/2 -z-10 size-[28rem] -translate-x-1/2 rounded-full bg-neon/20 blur-[120px]" aria-hidden="true" />
            <div :class="['auth-card glass-strong relative w-full rounded-[2rem] p-5 sm:p-7 lg:max-h-full lg:p-[clamp(1.25rem,3.2svh,2rem)]', wide ? 'max-w-[42rem]' : 'max-w-[28rem]']">
                <span class="auth-sheen" aria-hidden="true" />
                <!-- Encabezado compacto: logo + título en una fila -->
                <div class="flex items-center gap-4">
                    <Link :href="route('home')" class="shrink-0" aria-label="Volver al inicio">
                        <img :src="logo" alt="Acicalao's Barber" class="auth-logo h-12 w-auto drop-shadow-[0_0_20px_rgba(34,227,107,0.35)] lg:h-[clamp(2.5rem,6svh,3.5rem)]" />
                    </Link>
                    <div class="min-w-0">
                        <h1 class="display text-[clamp(2.25rem,5.5svh,3rem)] leading-none">{{ title }}</h1>
                        <p v-if="subtitle" class="mt-1 text-sm text-muted">{{ subtitle }}</p>
                    </div>
                </div>
                <div class="auth-content">
                    <slot />
                </div>
                <p class="mt-[clamp(0.75rem,2svh,1.25rem)] flex flex-wrap items-center justify-center gap-x-2 gap-y-1 border-t border-white/10 pt-[clamp(0.6rem,1.6svh,1rem)] text-center text-[11px] text-graphite">
                    <svg class="size-3.5 text-neon/80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                    <span>Contraseñas cifradas · Datos protegidos (Ley 1581 de 2012)</span>
                    <Link :href="route('privacy')" class="underline underline-offset-2 transition hover:text-fg">Política de privacidad</Link>
                </p>
            </div>
        </section>
    </div>
</template>
