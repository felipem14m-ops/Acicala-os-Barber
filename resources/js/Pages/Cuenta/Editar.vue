<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import Avatar from '@/Components/Avatar.vue';
import Cargando from '@/Components/Cargando.vue';
import { useAvisos } from '@/Composables/useAvisos';

/** "Mi perfil" de clientes y administradores: foto, nombre y celular. */
const props = defineProps({ account: Object, stats: { type: Object, default: null } });
const toast = useAvisos();

// --- Foto: se sube apenas se elige (con vista previa inmediata) ---
const preview = ref(null);
const uploading = ref(false);
const photoError = ref(null);
const dragging = ref(false);
const photoShown = computed(() => preview.value ?? props.account.avatar_url);

const clearPreview = () => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
};
onBeforeUnmount(clearPreview);

const upload = (file) => {
    photoError.value = null;
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return (photoError.value = 'Usa una imagen JPG, PNG o WEBP.');
    if (file.size > 4 * 1024 * 1024) return (photoError.value = 'La foto pesa más de 4 MB.');
    clearPreview();
    preview.value = URL.createObjectURL(file);
    router.post(route('account.photo'), { photo: file }, {
        forceFormData: true,
        preserveScroll: true,
        onStart: () => (uploading.value = true),
        onFinish: () => (uploading.value = false),
        onSuccess: clearPreview,
        onError: (e) => {
            clearPreview();
            photoError.value = e.photo ?? 'No se pudo subir la foto.';
        },
    });
};
const onPick = (e) => {
    upload(e.target.files[0]);
    e.target.value = '';
};
const onDrop = (e) => {
    dragging.value = false;
    upload(e.dataTransfer.files[0]);
};
const removePhoto = () =>
    router.delete(route('account.photo.destroy'), {
        preserveScroll: true,
        onStart: () => (uploading.value = true),
        onFinish: () => (uploading.value = false),
        onError: () => toast.error('No se pudo quitar la foto.'),
    });

// --- Datos ---
const form = useForm({ name: props.account.name, phone: props.account.phone ?? '' });
const save = () => form.put(route('account.update'), { preserveScroll: true, onSuccess: () => form.defaults() });

const since = computed(() =>
    props.account.member_since ? new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(new Date(`${props.account.member_since}T12:00:00`)) : null,
);
</script>

<template>
    <Head title="Mi perfil" />

    <div class="mx-auto max-w-4xl">
        <p class="overline-label">Tu cuenta</p>
        <h1 class="page-title mt-1">Mi perfil</h1>
        <p class="mt-1 text-muted">Tu foto aparece en tus reservas, en tus reseñas y en la agenda de tu barbero.</p>

        <div class="mt-8 grid gap-6 md:grid-cols-[300px_1fr]">
            <!-- Foto -->
            <section class="glass-card rounded-[1.75rem] flex flex-col items-center p-6 text-center">
                <label
                    :class="['group relative block cursor-pointer rounded-[2rem] transition', dragging && 'scale-[1.03]']"
                    @dragover.prevent="dragging = true"
                    @dragleave="dragging = false"
                    @drop.prevent="onDrop"
                >
                    <Avatar :src="photoShown" :name="account.name" size="size-40 text-5xl" rounded="rounded-[2rem]" :class="['ring-2 ring-offset-4 ring-offset-ink transition', dragging ? 'ring-neon' : 'ring-neon/40 group-hover:ring-neon/80']" />
                    <span class="absolute inset-0 grid place-items-center rounded-[2rem] bg-ink/60 opacity-0 backdrop-blur-[2px] transition group-hover:opacity-100" :class="uploading && '!opacity-100'">
                        <Cargando v-if="uploading" class="size-7 text-neon" />
                        <span v-else class="flex flex-col items-center gap-1 text-sm font-semibold text-mint">
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 8h3l2-3h6l2 3h3v11H4z" /><circle cx="12" cy="13" r="3.5" /></svg>
                            {{ photoShown ? 'Cambiar foto' : 'Subir foto' }}
                        </span>
                    </span>
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploading" @change="onPick" />
                </label>

                <p class="mt-5 text-lg font-semibold text-fg/90">{{ account.name }}</p>
                <p class="text-sm text-muted">{{ account.email }}</p>
                <p v-if="since" class="mt-1 text-xs text-soft">Miembro desde {{ since }}</p>

                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <label class="btn-green cursor-pointer !px-4 !py-2 text-sm" :class="uploading && 'pointer-events-none opacity-60'">
                        {{ photoShown ? 'Cambiar' : 'Subir foto' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploading" @change="onPick" />
                    </label>
                    <button v-if="account.avatar_url" type="button" class="btn-ghost !px-4 !py-2 text-sm text-danger/90" :disabled="uploading" @click="removePhoto">Quitar</button>
                </div>
                <p class="mt-3 text-xs text-soft">JPG, PNG o WEBP · máx. 4 MB · mínimo 200×200 px. También puedes arrastrarla.</p>
                <p v-if="photoError" class="mt-2 text-sm text-danger" role="alert">{{ photoError }}</p>
            </section>

            <div class="space-y-6">
                <!-- Resumen del cliente -->
                <section v-if="stats" class="grid grid-cols-3 gap-3">
                    <div class="glass-card rounded-[1.75rem] p-4">
                        <p class="text-[11px] tracking-wider text-muted uppercase">Visitas</p>
                        <p class="mt-1 text-3xl font-bold text-fg/95">{{ stats.visits }}</p>
                    </div>
                    <div class="glass-card rounded-[1.75rem] p-4">
                        <p class="text-[11px] tracking-wider text-muted uppercase">Próximas</p>
                        <p class="mt-1 text-3xl font-bold text-neon/90">{{ stats.upcoming }}</p>
                    </div>
                    <div class="glass-card rounded-[1.75rem] p-4">
                        <p class="text-[11px] tracking-wider text-muted uppercase">Barberos</p>
                        <p class="mt-1 text-3xl font-bold text-fg/95">{{ stats.barbers }}</p>
                    </div>
                </section>

                <!-- Datos -->
                <form class="glass-card rounded-[1.75rem] space-y-4 p-6" @submit.prevent="save">
                    <h2 class="font-display text-2xl tracking-wide text-fg/90 uppercase">Tus datos</h2>
                    <div>
                        <label class="label" for="name">Nombre</label>
                        <input id="name" v-model="form.name" class="input" required maxlength="100" autocomplete="name" />
                        <p v-if="form.errors.name" class="mt-1 text-sm text-danger">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="label" for="phone">Celular</label>
                        <input id="phone" v-model="form.phone" type="tel" class="input" maxlength="30" autocomplete="tel" placeholder="300 123 4567" />
                        <p class="mt-1 text-xs text-soft">Tu barbero lo usa para confirmarte o avisarte cambios.</p>
                        <p v-if="form.errors.phone" class="mt-1 text-sm text-danger">{{ form.errors.phone }}</p>
                    </div>
                    <div>
                        <label class="label" for="email">Correo</label>
                        <input id="email" :value="account.email" class="input opacity-60" disabled />
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <Link v-if="stats" :href="route('appointments.index')" class="btn-ghost">Mis citas</Link>
                        <BotonApp type="submit" :loading="form.processing" :disabled="!form.isDirty">Guardar cambios</BotonApp>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
