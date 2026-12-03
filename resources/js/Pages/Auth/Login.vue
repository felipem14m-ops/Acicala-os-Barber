<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import AuthShell from '@/Components/AuthShell.vue';

const form = useForm({ email: '', password: '', remember: true });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Ingresar" />
    <AuthShell eyebrow="Bienvenido de vuelta" :quote="'Tu estilo,\ntu turno.'">
        <h1 class="display mt-6 text-6xl">Ingresar</h1>
        <p class="mt-1 text-muted">Accede para reservar y ver tus citas.</p>
        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div>
                <label class="label" for="email">Correo</label>
                <input id="email" v-model="form.email" type="email" class="input" autocomplete="email" placeholder="tucorreo@ejemplo.com" required autofocus />
                <p v-if="form.errors.email" class="mt-1.5 text-sm text-danger">{{ form.errors.email }}</p>
            </div>
            <div>
                <label class="label" for="password">Contraseña</label>
                <input id="password" v-model="form.password" type="password" class="input" autocomplete="current-password" placeholder="••••••••" required />
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-muted">
                <input v-model="form.remember" type="checkbox" class="size-5 rounded" /> Recordarme
            </label>
            <AppButton type="submit" block :loading="form.processing">Ingresar</AppButton>
            <p class="text-center text-sm text-muted">
                ¿No tienes cuenta? <Link :href="route('register')" class="link">Regístrate</Link>
            </p>
        </form>
    </AuthShell>
</template>
