<script setup>
import { nextTick, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import MarcoAutenticacion from '@/Components/MarcoAutenticacion.vue';
import CampoContrasena from '@/Components/CampoContrasena.vue';

const form = useForm({ email: '', password: '', remember: false });
const passwordField = ref(null);
const errorBox = ref(null);

const submit = () => {
    passwordField.value?.hide();
    form.post(route('login'), {
        // La contraseña nunca se conserva en memoria tras el intento.
        onFinish: () => form.reset('password'),
        onError: () => nextTick(() => errorBox.value?.focus()),
    });
};
</script>

<template>
    <Head title="Ingresar" />
    <MarcoAutenticacion eyebrow="Bienvenido de vuelta" :quote="'Tu estilo,\ntu turno.'" title="Ingresar" subtitle="Accede para reservar y gestionar tus citas.">

        <div
            v-if="form.errors.email"
            ref="errorBox"
            tabindex="-1"
            role="alert"
            class="mt-[clamp(0.9rem,2.4svh,1.5rem)] flex gap-3 rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger focus:outline-none"
        >
            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" /></svg>
            <span>{{ form.errors.email }}</span>
        </div>

        <form class="mt-[clamp(0.9rem,2.4svh,1.5rem)] space-y-[clamp(0.7rem,1.7svh,1.1rem)]" novalidate @submit.prevent="submit">
            <div>
                <label class="label" for="email">Correo electrónico</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="input"
                    autocomplete="username"
                    inputmode="email"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="tucorreo@ejemplo.com"
                    maxlength="150"
                    :aria-invalid="!!form.errors.email || undefined"
                    required
                    autofocus
                />
            </div>
            <div>
                <div class="mb-1.5 flex items-baseline justify-between gap-3">
                    <label class="label mb-0" for="password">Contraseña</label>
                    <Link :href="route('password.request')" class="text-xs text-muted underline-offset-2 transition hover:text-neon hover:underline">¿Olvidaste tu contraseña?</Link>
                </div>
                <CampoContrasena id="password" ref="passwordField" v-model="form.password" autocomplete="current-password" maxlength="255" :invalid="!!form.errors.email" required />
            </div>
            <label class="flex min-h-11 cursor-pointer items-start gap-3 text-sm text-muted">
                <input v-model="form.remember" type="checkbox" class="mt-0.5 size-5 rounded" />
                <span>Mantener la sesión iniciada<span class="block text-xs text-graphite">Úsalo solo en un dispositivo personal.</span></span>
            </label>
            <BotonApp type="submit" block :loading="form.processing">Ingresar</BotonApp>
            <p class="text-center text-sm text-muted">
                ¿No tienes cuenta? <Link :href="route('register')" class="link">Crear cuenta</Link>
            </p>
        </form>
    </MarcoAutenticacion>
</template>
