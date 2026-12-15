<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import { useAvisos } from '@/Composables/useAvisos';

const props = defineProps({ barbers: Array, services: Array });
const toast = useAvisos();

const blank = {
    name: '', email: '', phone: '', password: '', bio: '', specialty: '', anios_experiencia: '', instagram: '',
    activo: true, porcentaje_comision: 50, service_ids: [], photo: null, remove_photo: false,
};
const editing = ref(null);
const form = useForm({ ...blank });
const preview = ref(null);
const photoShown = computed(() => (form.remove_photo ? null : preview.value ?? editing.value?.photo_url));

const open = (barber = null) => {
    editing.value = barber ?? {};
    preview.value = null;
    form.clearErrors();
    form.defaults({
        ...blank,
        name: barber?.name ?? '',
        email: barber?.email ?? '',
        phone: barber?.phone ?? '',
        bio: barber?.bio ?? '',
        specialty: barber?.specialty ?? '',
        anios_experiencia: barber?.anios_experiencia ?? '',
        instagram: barber?.instagram ? `@${barber.instagram}` : '',
        activo: barber?.activo ?? true,
        porcentaje_comision: barber?.porcentaje_comision ?? 50,
        service_ids: barber?.service_ids ? [...barber.service_ids] : props.services.map((s) => s.id),
    });
    form.reset();
};
const close = () => (editing.value = null);

const pickPhoto = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 4 * 1024 * 1024) return toast.error('La foto pesa más de 4 MB.');
    form.photo = file;
    form.remove_photo = false;
    preview.value = URL.createObjectURL(file);
};
const removePhoto = () => {
    form.photo = null;
    form.remove_photo = true;
    preview.value = null;
};

// Con archivos se envía POST + _method=put (multipart no funciona con PUT en PHP).
const save = () => {
    const opts = { preserveScroll: true, forceFormData: true, onSuccess: close };
    if (editing.value.id) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(route('admin.barbers.update', editing.value.id), opts);
    } else {
        form.transform((d) => d).post(route('admin.barbers.store'), opts);
    }
};
const serviceNames = (ids) => props.services.filter((s) => ids?.includes(s.id)).map((s) => s.name).join(', ');
</script>

<template>
    <Head title="Barberos" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Barberos</h1>
        <BotonApp @click="open()">+ Nuevo barbero</BotonApp>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <article v-for="b in barbers" :key="b.id" :class="['card transition', !b.activo && 'opacity-60']">
            <div class="flex items-center gap-3">
                <Avatar :src="b.photo_url" :name="b.name" size="size-14 text-lg" rounded="rounded-2xl" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ b.name }}</p>
                    <p class="truncate text-sm text-graphite">{{ b.specialty || b.email }}</p>
                    <CalificacionEstrellas v-if="b.rating" :value="b.rating" :count="b.reviews_count" size="size-3.5" class="mt-0.5" />
                </div>
                <button class="link text-sm" @click="open(b)">Editar</button>
            </div>
            <p class="mt-3 text-sm text-graphite">{{ serviceNames(b.service_ids) || 'Sin servicios asignados' }}</p>
            <p class="mt-2 text-xs text-muted">Comisión: <strong class="text-neon">{{ b.porcentaje_comision ?? 50 }}%</strong> barbero · {{ 100 - (b.porcentaje_comision ?? 50) }}% barbería</p>
            <div class="mt-3 flex items-center justify-between">
                <p v-if="!b.activo" class="text-xs font-semibold text-danger uppercase">Inactivo</p>
                <Link v-else :href="route('barbers.show', b.id)" class="text-xs font-medium text-steel hover:underline">Ver perfil público</Link>
                <p v-if="!b.photo_url" class="text-xs text-graphite">Sin foto</p>
            </div>
        </article>
    </div>

    <Modal :show="!!editing" :title="editing?.id ? 'Editar barbero' : 'Nuevo barbero'" max-width="max-w-2xl" @close="close">
        <form class="max-h-[75vh] space-y-4 overflow-y-auto pr-1" @submit.prevent="save">
            <div class="flex flex-wrap items-center gap-4">
                <Avatar :src="photoShown" :name="form.name || '?'" size="size-20 text-2xl" rounded="rounded-2xl" />
                <label class="btn-green cursor-pointer">
                    {{ photoShown ? 'Cambiar foto' : 'Subir foto' }}
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickPhoto" />
                </label>
                <BotonApp v-if="photoShown" variant="danger-ghost" @click="removePhoto">Quitar</BotonApp>
                <p v-if="form.errors.photo" class="w-full text-sm text-danger">{{ form.errors.photo }}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div v-for="f in [['name', 'Nombre', 'text'], ['email', 'Correo', 'email'], ['phone', 'Celular', 'tel'], ['password', editing?.id ? 'Nueva contraseña (opcional)' : 'Contraseña', 'password'], ['specialty', 'Especialidad', 'text'], ['anios_experiencia', 'Años de experiencia', 'number'], ['instagram', 'Instagram', 'text']]" :key="f[0]">
                    <label class="label">{{ f[1] }}</label>
                    <input v-model="form[f[0]]" :type="f[2]" class="input" :required="f[0] === 'name' || f[0] === 'email' || (f[0] === 'password' && !editing?.id)" />
                    <p v-if="form.errors[f[0]]" class="mt-1 text-sm text-danger">{{ form.errors[f[0]] }}</p>
                </div>
            </div>
            <div>
                <label class="label">Descripción</label>
                <textarea v-model="form.bio" rows="2" maxlength="500" class="input" />
            </div>
            <div>
                <label class="label">Servicios que ofrece</label>
                <div class="flex flex-wrap gap-2">
                    <label v-for="s in services" :key="s.id" :class="['cursor-pointer rounded-2xl px-3 py-1.5 text-sm ring-1 transition', form.service_ids.includes(s.id) ? 'bg-steel text-ink ring-steel' : 'bg-white/[0.05] ring-white/15']">
                        <input v-model="form.service_ids" type="checkbox" :value="s.id" class="sr-only" /> {{ s.name }}
                    </label>
                </div>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-3">
                <label class="label" for="commission">Comisión del barbero</label>
                <div class="flex items-center gap-3">
                    <input id="commission" v-model.number="form.porcentaje_comision" type="range" min="0" max="100" step="5" class="flex-1 accent-[#22e36b]" />
                    <input v-model.number="form.porcentaje_comision" type="number" min="0" max="100" class="input w-20 !py-1.5 text-center" aria-label="Porcentaje" />
                </div>
                <p class="mt-1 text-xs text-muted">{{ form.porcentaje_comision }}% para el barbero · {{ 100 - form.porcentaje_comision }}% para la barbería, de cada corte atendido.</p>
                <p v-if="form.errors.porcentaje_comision" class="mt-1 text-sm text-danger">{{ form.errors.porcentaje_comision }}</p>
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="form.activo" type="checkbox" class="size-5 rounded text-barber" /> Activo (recibe reservas)</label>
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <BotonApp variant="ghost" @click="close">Cancelar</BotonApp>
                <BotonApp type="submit" :loading="form.processing">Guardar</BotonApp>
            </div>
        </form>
    </Modal>
</template>
