<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import MarcoAutenticacion from '@/Components/MarcoAutenticacion.vue';
import CampoContrasena from '@/Components/CampoContrasena.vue';
import FortalezaContrasena from '@/Components/FortalezaContrasena.vue';

const props = defineProps({ token: String, email: String });

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const passwordField = ref(null);
const confirmField = ref(null);
const confirmMatches = computed(() => !!form.password_confirmation && form.password === form.password_confirmation);

const submit = () => {
    passwordField.value?.hide();
    confirmField.value?.hide();
    form.post(route('password.update'), { onFinish: () => form.reset('password', 'password_confirmation') });
};
</script>

<template>
    <Head title="Nueva contraseña" />
    <MarcoAutenticacion eyebrow="Último paso" :quote="'Nueva clave,\nmismo estilo.'" title="Nueva contraseña" subtitle="Elige una que no uses en otros sitios.">

        <div v-if="form.errors.email" role="alert" class="mt-6 rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger">
            {{ form.errors.email }} <Link :href="route('password.request')" class="link">Solicitar otro enlace</Link>
        </div>

        <form class="mt-[clamp(0.9rem,2.4svh,1.5rem)] space-y-[clamp(0.7rem,1.7svh,1.1rem)]" novalidate @submit.prevent="submit">
            <div>
                <label class="label" for="email">Correo electrónico</label>
                <input id="email" v-model="form.email" type="email" class="input opacity-80" autocomplete="username" readonly />
            </div>
            <div>
                <label class="label" for="password">Nueva contraseña</label>
                <CampoContrasena id="password" ref="passwordField" v-model="form.password" autocomplete="new-password" maxlength="72" describedby="password-rules" :invalid="!!form.errors.password" required autofocus />
                <FortalezaContrasena id="password-rules" :password="form.password" :email="form.email" />
                <p v-if="form.errors.password" class="mt-1.5 text-sm text-danger">{{ form.errors.password }}</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirmar contraseña</label>
                <CampoContrasena id="password_confirmation" ref="confirmField" v-model="form.password_confirmation" autocomplete="new-password" maxlength="72" describedby="confirm-status" :invalid="!!form.password_confirmation && !confirmMatches" required />
                <p v-if="form.password_confirmation" id="confirm-status" :class="['mt-1.5 text-xs', confirmMatches ? 'text-neon' : 'text-danger']" aria-live="polite">
                    {{ confirmMatches ? 'Las contraseñas coinciden' : 'Las contraseñas no coinciden' }}
                </p>
            </div>
            <p class="text-xs text-graphite">Al cambiarla se cerrará la sesión en tus otros dispositivos.</p>
            <BotonApp type="submit" block :loading="form.processing">Guardar contraseña</BotonApp>
        </form>
    </MarcoAutenticacion>
</template>
