<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import MarcoAutenticacion from '@/Components/MarcoAutenticacion.vue';
import CampoContrasena from '@/Components/CampoContrasena.vue';
import FortalezaContrasena from '@/Components/FortalezaContrasena.vue';

const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '', data_consent: false });
const passwordField = ref(null);
const confirmField = ref(null);
const errorBox = ref(null);

const errorCount = computed(() => Object.keys(form.errors).length);
const confirmMatches = computed(() => !!form.password_confirmation && form.password === form.password_confirmation);

const submit = () => {
    passwordField.value?.hide();
    confirmField.value?.hide();
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
        onError: () => nextTick(() => errorBox.value?.focus()),
    });
};

const fields = [
    { key: 'name', label: 'Nombre completo', type: 'text', autocomplete: 'name', placeholder: 'Ej. Andrés Gómez', maxlength: 100 },
    { key: 'phone', label: 'Celular (WhatsApp)', type: 'tel', autocomplete: 'tel', placeholder: '300 000 0000', maxlength: 20, inputmode: 'tel' },
    { key: 'email', label: 'Correo electrónico', type: 'email', autocomplete: 'email', placeholder: 'tucorreo@ejemplo.com', maxlength: 150, inputmode: 'email' },
];
</script>

<template>
    <Head title="Crear cuenta" />
    <MarcoAutenticacion eyebrow="Únete al clan" :quote="'Reserva\nsin filas.'" title="Crear cuenta" subtitle="Te avisamos de tus citas por WhatsApp." wide>

        <div v-if="errorCount" ref="errorBox" tabindex="-1" role="alert" class="mt-[clamp(0.9rem,2.4svh,1.5rem)] rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger focus:outline-none">
            Revisa {{ errorCount === 1 ? 'el campo marcado' : `los ${errorCount} campos marcados` }} para continuar.
        </div>

        <form class="mt-[clamp(0.9rem,2.4svh,1.5rem)] space-y-[clamp(0.7rem,1.7svh,1.1rem)]" novalidate @submit.prevent="submit">
            <!-- Datos personales: 3 columnas en escritorio -->
            <div class="grid gap-[clamp(0.7rem,1.7svh,1.1rem)] sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="f in fields" :key="f.key" :class="f.key === 'email' && 'sm:col-span-2 lg:col-span-1'">
                <label class="label" :for="f.key">{{ f.label }}</label>
                <input
                    :id="f.key"
                    v-model="form[f.key]"
                    :type="f.type"
                    :autocomplete="f.autocomplete"
                    :inputmode="f.inputmode"
                    :placeholder="f.placeholder"
                    :maxlength="f.maxlength"
                    :aria-invalid="!!form.errors[f.key] || undefined"
                    :aria-describedby="form.errors[f.key] ? `${f.key}-error` : undefined"
                    :class="['input', form.errors[f.key] && 'border-danger/60']"
                    required
                />
                <p v-if="form.errors[f.key]" :id="`${f.key}-error`" class="mt-1.5 text-sm text-danger">{{ form.errors[f.key] }}</p>
                <p v-if="f.key === 'email' && form.errors.email?.includes('Ya existe')" class="mt-1 text-sm">
                    <Link :href="route('login')" class="link">Ingresar</Link> · <Link :href="route('password.request')" class="link">Recuperar contraseña</Link>
                </p>
            </div>
            </div>

            <!-- Contraseña y confirmación lado a lado -->
            <div class="grid gap-[clamp(0.7rem,1.7svh,1.1rem)] sm:grid-cols-2">
            <div>
                <label class="label" for="password">Contraseña</label>
                <CampoContrasena
                    id="password"
                    ref="passwordField"
                    v-model="form.password"
                    autocomplete="new-password"
                    maxlength="72"
                    describedby="password-rules"
                    :invalid="!!form.errors.password"
                    required
                />
                <p v-if="form.errors.password" class="mt-1.5 text-sm text-danger">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="label" for="password_confirmation">Confirmar contraseña</label>
                <CampoContrasena
                    id="password_confirmation"
                    ref="confirmField"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    maxlength="72"
                    describedby="confirm-status"
                    :invalid="!!form.password_confirmation && !confirmMatches"
                    required
                />
                <p v-if="form.password_confirmation" id="confirm-status" :class="['mt-1.5 text-xs', confirmMatches ? 'text-neon' : 'text-danger']" aria-live="polite">
                    {{ confirmMatches ? 'Las contraseñas coinciden' : 'Las contraseñas no coinciden' }}
                </p>
            </div>
            </div>
            <FortalezaContrasena id="password-rules" class="!mt-2" columns :password="form.password" :name="form.name" :email="form.email" />

            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-white/10 bg-white/[0.03] px-3.5 py-2.5 text-[13px] leading-snug text-muted">
                <input v-model="form.data_consent" type="checkbox" class="mt-0.5 size-5 shrink-0 rounded" :aria-invalid="!!form.errors.data_consent || undefined" required />
                <span>
                    Autorizo el tratamiento de mis datos personales para gestionar mis citas y recibir avisos, según la
                    <Link :href="route('privacy')" class="link" target="_blank">política de privacidad</Link>.
                </span>
            </label>
            <p v-if="form.errors.data_consent" class="-mt-2 text-sm text-danger">{{ form.errors.data_consent }}</p>

            <div class="flex flex-col-reverse items-center gap-3 sm:flex-row sm:justify-between">
                <p class="text-sm text-muted">¿Ya tienes cuenta? <Link :href="route('login')" class="link">Ingresar</Link></p>
                <BotonApp type="submit" class="w-full sm:w-auto sm:min-w-52" :loading="form.processing">Crear cuenta</BotonApp>
            </div>
        </form>
    </MarcoAutenticacion>
</template>
