<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import Avatar from '@/Components/Avatar.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import VisorImagen from '@/Components/VisorImagen.vue';
import Modal from '@/Components/Modal.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import { useAvisos } from '@/Composables/useAvisos';
import { shortDate } from '@/Composables/formato';

const props = defineProps({ barber: Object, phone: String, reviews: Array, maxPortfolio: Number });
const toast = useAvisos();

// --- Datos del perfil ---
const form = useForm({
    name: props.barber.name,
    phone: props.phone ?? '',
    specialty: props.barber.specialty ?? '',
    anios_experiencia: props.barber.anios_experiencia ?? '',
    instagram: props.barber.instagram ? `@${props.barber.instagram}` : '',
    bio: props.barber.bio ?? '',
    photo: null,
    remove_photo: false,
});
const preview = ref(null);
const photoShown = computed(() => (form.remove_photo ? null : preview.value ?? props.barber.photo_url));

const pickPhoto = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 4 * 1024 * 1024) return toast.error('La foto pesa más de 4 MB.');
    form.photo = file;
    form.remove_photo = false;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = URL.createObjectURL(file);
};
const removePhoto = () => {
    form.photo = null;
    form.remove_photo = true;
    preview.value = null;
};
const save = () =>
    form.post(route('barber.profile.update'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.photo = null;
            form.remove_photo = false;
            preview.value = null;
        },
    });

// --- Portafolio ---
const upload = useForm({ images: [], caption: '' });
const uploadPreviews = ref([]);
const left = computed(() => props.maxPortfolio - props.barber.portfolio.length);

const pickImages = (e) => {
    const files = [...e.target.files].filter((f) => f.size <= 4 * 1024 * 1024).slice(0, Math.min(10, left.value));
    if (files.length < e.target.files.length) toast.error('Algunas fotos no se agregaron (máx. 4 MB cada una, 10 por vez).');
    upload.images = files;
    uploadPreviews.value.forEach(URL.revokeObjectURL);
    uploadPreviews.value = files.map((f) => URL.createObjectURL(f));
    e.target.value = '';
};
const clearUpload = () => {
    uploadPreviews.value.forEach(URL.revokeObjectURL);
    uploadPreviews.value = [];
    upload.reset();
};
const sendUpload = () =>
    upload.post(route('barber.portfolio.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: clearUpload,
        onError: (errors) => toast.error(Object.values(errors)[0]),
    });

const toDelete = ref(null);
const destroy = () => {
    const id = toDelete.value.id;
    toDelete.value = null;
    router.delete(route('barber.portfolio.destroy', id), { preserveScroll: true });
};
const photo = ref(null);

onBeforeUnmount(() => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    uploadPreviews.value.forEach(URL.revokeObjectURL);
});
</script>

<template>
    <Head title="Mi perfil" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Mi perfil</h1>
            <p class="mt-1 text-graphite">Así te ven los clientes antes de reservar.</p>
        </div>
        <Link :href="route('barbers.show', barber.id)" class="link text-sm">Ver mi perfil público →</Link>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <!-- Datos -->
        <form class="card space-y-4" @submit.prevent="save">
            <div class="flex flex-wrap items-center gap-5">
                <Avatar :src="photoShown" :name="form.name" size="size-24 text-3xl" rounded="rounded-3xl" />
                <div class="flex flex-wrap gap-2">
                    <label class="btn-green cursor-pointer">
                        {{ photoShown ? 'Cambiar foto' : 'Subir foto' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickPhoto" />
                    </label>
                    <BotonApp v-if="photoShown" variant="danger-ghost" @click="removePhoto">Quitar</BotonApp>
                </div>
                <p class="w-full text-xs text-graphite">JPG, PNG o WEBP de máximo 4 MB. Una foto de frente y con buena luz genera más confianza.</p>
                <p v-if="form.errors.photo" class="w-full text-sm text-danger">{{ form.errors.photo }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nombre</label>
                    <input id="name" v-model="form.name" class="input" required maxlength="100" />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-danger">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="label" for="phone">Celular (privado)</label>
                    <input id="phone" v-model="form.phone" type="tel" class="input" maxlength="30" />
                    <p class="mt-1 text-xs text-graphite">No se muestra a los clientes.</p>
                </div>
                <div>
                    <label class="label" for="specialty">Especialidad</label>
                    <input id="specialty" v-model="form.specialty" class="input" maxlength="100" placeholder="Ej: Degradados y diseños" />
                </div>
                <div>
                    <label class="label" for="years">Años de experiencia</label>
                    <input id="years" v-model="form.anios_experiencia" type="number" min="0" max="60" class="input" />
                    <p v-if="form.errors.anios_experiencia" class="mt-1 text-sm text-danger">{{ form.errors.anios_experiencia }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="ig">Instagram</label>
                    <input id="ig" v-model="form.instagram" class="input" maxlength="60" placeholder="@tuusuario" />
                    <p v-if="form.errors.instagram" class="mt-1 text-sm text-danger">{{ form.errors.instagram }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="bio">Sobre ti</label>
                    <textarea id="bio" v-model="form.bio" rows="3" maxlength="500" class="input" placeholder="Cuéntales a los clientes tu estilo y qué te apasiona del oficio." />
                    <p class="mt-1 text-right text-xs text-graphite">{{ form.bio.length }}/500</p>
                </div>
            </div>
            <div class="flex justify-end">
                <BotonApp type="submit" :loading="form.processing" :disabled="!form.isDirty">Guardar cambios</BotonApp>
            </div>
        </form>

        <!-- Reseñas recibidas -->
        <aside class="card h-fit">
            <h2 class="font-bold">Tus calificaciones</h2>
            <div class="mt-2">
                <CalificacionEstrellas v-if="barber.rating" :value="barber.rating" :count="barber.reviews_count" size="size-5" />
                <p v-else class="text-sm text-graphite">Aún no tienes calificaciones.</p>
            </div>
            <div class="mt-4 max-h-96 space-y-3 overflow-y-auto pr-1">
                <div v-for="r in reviews" :key="r.id" class="rounded-2xl bg-white/[0.05] p-3 ring-1 ring-white/10">
                    <div class="flex items-center justify-between">
                        <CalificacionEstrellas :value="r.rating" size="size-3.5" />
                        <span class="text-xs text-graphite">{{ shortDate(r.created_at) }}</span>
                    </div>
                    <p v-if="r.comment" class="mt-1 text-sm">“{{ r.comment }}”</p>
                    <p class="mt-2 flex items-center gap-2 text-xs text-graphite">
                        <Avatar :src="r.author_avatar" :name="r.author" size="size-6 text-[9px]" />
                        <span><span class="font-medium text-fg/80">{{ r.author }}</span><span v-if="r.service"> · {{ r.service }}</span></span>
                    </p>
                </div>
            </div>
        </aside>
    </div>

    <!-- Portafolio -->
    <section class="mt-10">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-display text-4xl tracking-wide text-white/90 uppercase">Mi portafolio</h2>
                <p class="text-sm text-graphite">{{ barber.portfolio.length }} de {{ maxPortfolio }} fotos. Sube tus mejores cortes.</p>
            </div>
            <label v-if="left > 0 && !upload.images.length" class="btn-primary cursor-pointer">
                + Agregar fotos
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="pickImages" />
            </label>
        </div>

        <!-- Fotos elegidas, antes de subir -->
        <Transition name="page">
            <div v-if="upload.images.length" class="card mt-4">
                <div class="flex gap-3 overflow-x-auto pb-2">
                    <img v-for="(src, i) in uploadPreviews" :key="i" :src="src" alt="" class="size-24 shrink-0 rounded-2xl object-cover" />
                </div>
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <div class="min-w-48 flex-1">
                        <label class="label" for="caption">Descripción (opcional)</label>
                        <input id="caption" v-model="upload.caption" class="input" maxlength="120" placeholder="Ej: Fade bajo con diseño" />
                    </div>
                    <BotonApp variant="ghost" @click="clearUpload">Cancelar</BotonApp>
                    <BotonApp :loading="upload.processing" @click="sendUpload">Subir {{ upload.images.length }} {{ upload.images.length === 1 ? 'foto' : 'fotos' }}</BotonApp>
                </div>
                <div v-if="upload.progress" class="mt-3 h-1.5 overflow-hidden rounded-full bg-cream-dark">
                    <div class="h-full bg-barber transition-all" :style="{ width: `${upload.progress.percentage}%` }" />
                </div>
            </div>
        </Transition>

        <EstadoVacio v-if="!barber.portfolio.length && !upload.images.length" class="mt-4" title="Tu portafolio está vacío" text="Los clientes eligen barbero viendo su trabajo. ¡Sube tus primeros cortes!" />

        <TransitionGroup v-else name="list" tag="div" class="relative mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div v-for="(item, i) in barber.portfolio" :key="item.id" class="group relative aspect-square overflow-hidden rounded-2xl bg-cream-dark">
                <button type="button" class="size-full" :aria-label="`Ver foto ${i + 1}`" @click="photo = i">
                    <img :src="item.url" :alt="item.caption || 'Corte'" loading="lazy" class="size-full object-cover" />
                </button>
                <button
                    type="button"
                    class="absolute top-2 right-2 rounded-full bg-charcoal/70 px-2.5 py-1 text-xs font-semibold text-white opacity-100 transition hover:bg-danger sm:opacity-0 sm:group-hover:opacity-100"
                    @click="toDelete = item"
                >
                    Eliminar
                </button>
            </div>
        </TransitionGroup>
    </section>

    <VisorImagen v-model:index="photo" :items="barber.portfolio" />

    <Modal :show="!!toDelete" title="¿Eliminar esta foto?" @close="toDelete = null">
        <img v-if="toDelete" :src="toDelete.url" alt="" class="mx-auto max-h-60 rounded-2xl object-cover" />
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <BotonApp variant="ghost" @click="toDelete = null">Volver</BotonApp>
            <BotonApp @click="destroy">Sí, eliminar</BotonApp>
        </div>
    </Modal>
</template>
