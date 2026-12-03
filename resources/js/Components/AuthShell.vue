<script setup>
import { Link } from '@inertiajs/vue3';
import logo from '../../images/brand/logo.webp';
import mural from '../../images/brand/mural.webp';

/** Pantalla de acceso: mural con parallax a la izquierda y formulario de vidrio a la derecha. */
defineProps({ eyebrow: String, quote: String });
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
        <section class="safe-x-wide relative flex items-center justify-center pt-[calc(7rem+env(safe-area-inset-top,0px))] pb-[calc(4rem+env(safe-area-inset-bottom,0px))]">
            <img :src="mural" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-20 lg:hidden" aria-hidden="true" />
            <div class="auth-glow pointer-events-none absolute top-1/4 left-1/2 -z-10 size-[28rem] -translate-x-1/2 rounded-full bg-neon/20 blur-[120px]" aria-hidden="true" />
            <div class="auth-card glass-strong relative w-full max-w-md rounded-[2rem] p-6 sm:p-10">
                <span class="auth-sheen" aria-hidden="true" />
                <Link :href="route('home')" class="inline-block" aria-label="Volver al inicio">
                    <img :src="logo" alt="Acicalaos Barber" class="auth-logo h-20 w-auto drop-shadow-[0_0_20px_rgba(34,227,107,0.35)]" />
                </Link>
                <div class="auth-content">
                    <slot />
                </div>
            </div>
        </section>
    </div>
</template>
