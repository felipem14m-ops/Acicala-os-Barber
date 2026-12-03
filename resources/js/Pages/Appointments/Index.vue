<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import StarRating from '@/Components/StarRating.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useToast } from '@/Composables/useToast';
import { money, time, longDate } from '@/Composables/format';

const props = defineProps({ appointments: Array, cancellationLimitHours: Number });
const toast = useToast();

const tab = ref('upcoming');
const active = ['pending', 'confirmed'];
const upcoming = computed(() =>
    props.appointments
        .filter((a) => active.includes(a.status) && new Date(a.starts_at) >= new Date())
        .sort((a, b) => a.starts_at.localeCompare(b.starts_at)),
);
const history = computed(() => props.appointments.filter((a) => !upcoming.value.includes(a)));
const list = computed(() => (tab.value === 'upcoming' ? upcoming.value : history.value));

// Cancelar con actualización optimista: la tarjeta cambia al instante y
// Inertia revierte solo si el servidor rechaza la petición.
const toCancel = ref(null);
const cancel = () => {
    const id = toCancel.value.id;
    toCancel.value = null;
    router.patch(route('appointments.cancel', id), {}, {
        preserveScroll: true,
        optimistic: (current) => ({
            appointments: current.appointments.map((a) =>
                a.id === id ? { ...a, status: 'cancelled', status_label: 'Cancelada', can_modify: false } : a,
            ),
        }),
        onError: (errors) => toast.error(errors.status ?? 'No se pudo cancelar la cita.'),
    });
};

// Calificar una cita atendida.
const pendingReviews = computed(() => props.appointments.filter((a) => a.can_review).length);
const toReview = ref(null);
const review = useForm({ rating: 0, comment: '' });
const openReview = (a) => {
    review.reset();
    review.clearErrors();
    toReview.value = a;
};
const sendReview = () =>
    review.post(route('appointments.review', toReview.value.id), {
        preserveScroll: true,
        onSuccess: () => (toReview.value = null),
        onError: (errors) => toast.error(errors.rating ?? 'No se pudo guardar la calificación.'),
    });
</script>

<template>
    <Head title="Mis citas" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Mis citas</h1>
            <p class="mt-1 text-sm text-graphite">Puedes cancelar o reprogramar hasta {{ cancellationLimitHours }} h antes.</p>
        </div>
        <Link :href="route('booking.create')" class="btn-primary">Nueva cita</Link>
    </div>

    <div class="mt-6 flex w-full rounded-2xl bg-cream-dark p-1 sm:inline-flex sm:w-auto">
        <button
            v-for="t in [{ k: 'upcoming', l: `Próximas (${upcoming.length})` }, { k: 'history', l: pendingReviews ? `Historial · ${pendingReviews} por calificar` : 'Historial' }]"
            :key="t.k"
            :class="['min-h-11 flex-1 rounded-xl px-4 py-2 text-sm font-medium transition sm:flex-none', tab === t.k ? 'bg-white/[0.05] shadow-sm' : 'text-graphite']"
            @click="tab = t.k"
        >
            {{ t.l }}
        </button>
    </div>

    <div class="relative mt-6">
        <EmptyState v-if="!list.length" :title="tab === 'upcoming' ? 'No tienes citas próximas' : 'Aún no hay historial'">
            <Link v-if="tab === 'upcoming'" :href="route('booking.create')" class="link">Reservar ahora</Link>
        </EmptyState>

        <TransitionGroup name="list" tag="div" class="space-y-3">
            <article v-for="a in list" :key="a.id" class="card flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center">
                <!-- Celular: barbero + hora arriba y estado a la derecha; escritorio: en línea -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <Avatar :src="a.barber.photo_url" :name="a.barber.name" size="size-12 text-base sm:size-14 sm:text-lg" rounded="rounded-2xl" class="shrink-0" />
                    <div class="w-24 shrink-0 rounded-2xl border border-neon/30 bg-neon/10 px-2 py-2 text-center whitespace-nowrap text-mint">
                        <p class="text-lg font-bold">{{ time(a.starts_at) }}</p>
                    </div>
                    <span class="ml-auto sm:hidden"><StatusBadge :status="a.status" :label="a.status_label" /></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold">{{ a.service.name }}</p>
                        <span class="hidden sm:contents"><StatusBadge :status="a.status" :label="a.status_label" /></span>
                    </div>
                    <p class="text-sm text-graphite">{{ longDate(a.starts_at) }} · con {{ a.barber.name }} · {{ money(a.price) }}</p>
                </div>
                <div v-if="a.can_modify" class="grid grid-cols-2 gap-2 sm:flex">
                    <Link :href="route('booking.create', { reschedule: a.id })" class="btn-glass px-4 text-neon hover:text-mint">Reprogramar</Link>
                    <AppButton variant="danger-ghost" class="ring-1 ring-danger/30 sm:ring-0" @click="toCancel = a">Cancelar</AppButton>
                </div>
                <AppButton v-else-if="a.can_review" variant="secondary" class="w-full sm:w-auto" @click="openReview(a)">★ Calificar</AppButton>
                <StarRating v-else-if="a.review" :value="a.review.rating" title="Tu calificación" />
            </article>
        </TransitionGroup>
    </div>

    <Modal :show="!!toCancel" title="¿Cancelar esta cita?" @close="toCancel = null">
        <p v-if="toCancel" class="text-graphite">
            {{ toCancel.service.name }} con {{ toCancel.barber.name }}, {{ longDate(toCancel.starts_at).toLowerCase() }}, a las {{ time(toCancel.starts_at) }}
        </p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <AppButton variant="ghost" @click="toCancel = null">Volver</AppButton>
            <AppButton @click="cancel">Sí, cancelar</AppButton>
        </div>
    </Modal>

    <Modal :show="!!toReview" title="¿Cómo te fue?" @close="toReview = null">
        <form v-if="toReview" @submit.prevent="sendReview">
            <div class="flex items-center gap-3">
                <Avatar :src="toReview.barber.photo_url" :name="toReview.barber.name" size="size-12" rounded="rounded-2xl" />
                <p class="text-graphite">
                    {{ toReview.service.name }} con <strong class="text-fg">{{ toReview.barber.name }}</strong>,
                    {{ longDate(toReview.starts_at).toLowerCase() }}.
                </p>
            </div>
            <div class="mt-5 flex justify-center">
                <StarRating v-model="review.rating" editable />
            </div>
            <label class="label mt-5" for="comment">Comentario (opcional)</label>
            <textarea id="comment" v-model="review.comment" rows="3" maxlength="500" class="input" placeholder="Cuéntanos qué te gustó o qué podemos mejorar." />
            <p class="mt-1 text-xs text-graphite">Se publicará con tu primer nombre y la inicial de tu apellido.</p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="toReview = null">Después</AppButton>
                <AppButton type="submit" :disabled="!review.rating" :loading="review.processing">Enviar calificación</AppButton>
            </div>
        </form>
    </Modal>
</template>
