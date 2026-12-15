<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import MarcoAutenticacion from '@/Components/MarcoAutenticacion.vue';

const form = useForm({ email: '' });
const sentTo = ref('');
const submit = () => form.post(route('password.email'), { preserveScroll: true, onSuccess: () => (sentTo.value = form.email) });
</script>

<template>
    <Head title="Recuperar contraseña" />
    <MarcoAutenticacion eyebrow="Sin problema" :quote="'Volvemos\na empezar.'" title="Recuperar acceso">

        <div v-if="sentTo" class="mt-6 space-y-4" role="status">
            <div class="rounded-2xl border border-neon/40 bg-neon/10 p-4 text-sm">
                <p class="font-semibold text-fg">Revisa tu correo</p>
                <p class="mt-1 text-muted">Si <strong class="text-fg">{{ sentTo }}</strong> tiene una cuenta, te llegará un enlace para crear una nueva contraseña. Vence en 60 minutos y solo funciona una vez.</p>
            </div>
            <p class="text-sm text-graphite">¿No llega? Revisa la carpeta de spam o <button type="button" class="link" @click="sentTo = ''">intenta con otro correo</button>.</p>
            <Link :href="route('login')" class="btn-glass w-full justify-center">Volver a ingresar</Link>
        </div>

        <template v-else>
            <p class="mt-1 text-muted">Escribe el correo de tu cuenta y te enviaremos un enlace seguro para restablecer la contraseña.</p>
            <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
                <div>
                    <label class="label" for="email">Correo electrónico</label>
                    <input id="email" v-model="form.email" type="email" class="input" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="150" placeholder="tucorreo@ejemplo.com" :aria-invalid="!!form.errors.email || undefined" required autofocus />
                    <p v-if="form.errors.email" class="mt-1.5 text-sm text-danger" role="alert">{{ form.errors.email }}</p>
                </div>
                <BotonApp type="submit" block :loading="form.processing">Enviar enlace</BotonApp>
                <p class="text-center text-sm text-muted"><Link :href="route('login')" class="link">← Volver a ingresar</Link></p>
            </form>
        </template>
    </MarcoAutenticacion>
</template>
