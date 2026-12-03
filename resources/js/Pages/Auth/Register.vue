<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import AuthShell from '@/Components/AuthShell.vue';

const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
const fields = [
    { key: 'name', label: 'Nombre', type: 'text', autocomplete: 'name', placeholder: 'Tu nombre completo' },
    { key: 'email', label: 'Correo', type: 'email', autocomplete: 'email', placeholder: 'tucorreo@ejemplo.com' },
    { key: 'phone', label: 'Celular (WhatsApp)', type: 'tel', autocomplete: 'tel', placeholder: '300 000 0000' },
    { key: 'password', label: 'Contraseña', type: 'password', autocomplete: 'new-password', placeholder: '••••••••' },
    { key: 'password_confirmation', label: 'Confirmar contraseña', type: 'password', autocomplete: 'new-password', placeholder: '••••••••' },
];
</script>

<template>
    <Head title="Crear cuenta" />
    <AuthShell eyebrow="Únete al clan" :quote="'Reserva\nsin filas.'">
        <h1 class="display mt-6 text-6xl">Crear cuenta</h1>
        <p class="mt-1 text-muted">Te avisamos de tus citas por WhatsApp.</p>
        <form class="mt-8 space-y-4" @submit.prevent="submit">
            <div v-for="f in fields" :key="f.key">
                <label class="label" :for="f.key">{{ f.label }}</label>
                <input :id="f.key" v-model="form[f.key]" :type="f.type" :autocomplete="f.autocomplete" :placeholder="f.placeholder" class="input" required />
                <p v-if="form.errors[f.key]" class="mt-1.5 text-sm text-danger">{{ form.errors[f.key] }}</p>
            </div>
            <AppButton type="submit" block :loading="form.processing">Crear cuenta</AppButton>
            <p class="text-center text-sm text-muted">¿Ya tienes cuenta? <Link :href="route('login')" class="link">Ingresa</Link></p>
        </form>
    </AuthShell>
</template>
