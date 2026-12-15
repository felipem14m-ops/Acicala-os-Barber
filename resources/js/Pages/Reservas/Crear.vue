<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import Avatar from '@/Components/Avatar.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import { useAvisos } from '@/Composables/useAvisos';
import { money, minutes, time, longDate, todayISO, addDays, dayParts } from '@/Composables/formato';

/**
 * Reserva en una sola pantalla: servicio -> barbero -> día -> hora -> confirmar.
 * Los horarios se cargan con una recarga parcial (only: ['slots']) y se guardan
 * en caché local, así volver a un día ya visto es instantáneo.
 */
const props = defineProps({
    services: Array,
    barbers: Array,
    slots: { type: Array, default: null },
    reschedule: { type: Object, default: null },
    horizonDays: Number,
});

const toast = useAvisos();
const isReschedule = computed(() => !!props.reschedule);

// Si llega desde el perfil de un barbero (?barber=ID), queda preseleccionado.
const preselected = Number(new URLSearchParams(window.location.search).get('barber')) || null;

const form = useForm({
    servicio_id: props.reschedule?.service?.id ?? null,
    barbero_id: props.reschedule?.barber?.id ?? (props.barbers.some((b) => b.id === preselected) ? preselected : null),
    inicia_en: null,
    notes: '',
});
const date = ref(todayISO());

const service = computed(() => props.services.find((s) => s.id === form.servicio_id));
const barber = computed(() => props.barbers.find((b) => b.id === form.barbero_id));
const availableBarbers = computed(() =>
    form.servicio_id ? props.barbers.filter((b) => b.service_ids?.includes(form.servicio_id)) : props.barbers,
);
const days = computed(() => Array.from({ length: props.horizonDays + 1 }, (_, i) => addDays(todayISO(), i)));

// --- Horarios ---
const cache = new Map();
const currentSlots = ref([]);
const loadingSlots = ref(false);
const cacheKey = () => `${form.servicio_id}|${form.barbero_id}|${date.value}`;

const loadSlots = ({ force = false } = {}) => {
    form.inicia_en = null;
    if (!form.servicio_id || !form.barbero_id || !date.value) return;

    const key = cacheKey();
    if (!force && cache.has(key)) {
        currentSlots.value = cache.get(key);
        return;
    }

    router.reload({
        only: ['slots'],
        data: {
            servicio_id: form.servicio_id,
            barbero_id: form.barbero_id,
            date: date.value,
            ...(props.reschedule ? { reschedule: props.reschedule.id } : {}),
        },
        onStart: () => (loadingSlots.value = true),
        onFinish: () => (loadingSlots.value = false),
        onSuccess: (page) => {
            cache.set(key, page.props.slots ?? []);
            if (key === cacheKey()) currentSlots.value = page.props.slots ?? [];
        },
    });
};

watch(() => form.servicio_id, () => {
    if (form.barbero_id && !availableBarbers.value.some((b) => b.id === form.barbero_id)) form.barbero_id = null;
    loadSlots();
});
watch(() => form.barbero_id, () => loadSlots());
watch(date, () => loadSlots());
if (form.servicio_id && form.barbero_id) loadSlots();

const morning = computed(() => currentSlots.value.filter((s) => Number(s.start.slice(11, 13)) < 12));
const afternoon = computed(() => currentSlots.value.filter((s) => Number(s.start.slice(11, 13)) >= 12));

// --- En celular: al elegir, baja al siguiente paso (que aparece debajo, fuera de la pantalla) ---
const stepBarber = ref(null);
const stepDay = ref(null);
const stepHour = ref(null);
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const advanceTo = async (target) => {
    if (window.matchMedia('(min-width: 1024px)').matches) return;
    await nextTick();
    target.value?.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
};
const pickService = (id) => {
    form.servicio_id = id;
    advanceTo(form.barbero_id ? stepDay : stepBarber);
};
const pickBarber = (id) => {
    form.barbero_id = id;
    advanceTo(stepDay);
};
const pickDate = (d) => {
    date.value = d;
    advanceTo(stepHour);
};

// --- Confirmar ---
const submit = () => {
    const options = {
        preserveScroll: true,
        onError: (errors) => {
            toast.error(errors.inicia_en || errors.status || errors.servicio_id || 'Revisa los datos de la reserva.');
            cache.clear();
            loadSlots({ force: true }); // el horario pudo ocuparse: refrescamos
        },
    };

    if (isReschedule.value) {
        form.transform((d) => ({ inicia_en: d.inicia_en })).patch(route('appointments.reschedule', props.reschedule.id), options);
    } else {
        form.post(route('booking.store'), options);
    }
};
</script>

<template>
    <Head :title="isReschedule ? 'Reprogramar cita' : 'Reservar'" />

    <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
        <div class="min-w-0 space-y-8">
            <header>
                <h1 class="page-title">{{ isReschedule ? 'Reprogramar cita' : 'Reserva tu cita' }}</h1>
                <p class="mt-1 text-graphite">{{ isReschedule ? 'Elige un nuevo día y hora.' : 'Cuatro pasos y listo.' }}</p>
            </header>

            <!-- 1. Servicio -->
            <section v-if="!isReschedule">
                <h2 class="mb-3 text-sm font-semibold tracking-wide text-graphite uppercase">1 · Servicio</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        v-for="s in services"
                        :key="s.id"
                        type="button"
                        :class="[
                            'card w-full text-left transition duration-150 hover:-translate-y-0.5 hover:shadow-md',
                            form.servicio_id === s.id ? 'ring-2 ring-barber' : '',
                        ]"
                        :aria-pressed="form.servicio_id === s.id"
                        @click="pickService(s.id)"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-semibold">{{ s.name }}</span>
                            <span class="font-bold text-barber">{{ money(s.price) }}</span>
                        </div>
                        <p class="mt-1 text-sm text-graphite">{{ minutes(s.duracion_minutos) }} · {{ s.description }}</p>
                    </button>
                </div>
            </section>

            <!-- 2. Barbero -->
            <Transition name="page">
                <section v-if="form.servicio_id && !isReschedule" ref="stepBarber" class="scroll-mt-[calc(6.5rem+env(safe-area-inset-top,0px))]">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-graphite uppercase">2 · Barbero</h2>
                    <EstadoVacio v-if="!availableBarbers.length" title="Nadie ofrece este servicio por ahora" text="Prueba con otro servicio." />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div
                            v-for="b in availableBarbers"
                            :key="b.id"
                            :class="[
                                'flex items-center gap-3 rounded-2xl bg-white/[0.05] p-3 shadow-sm ring-1 transition duration-150',
                                form.barbero_id === b.id ? 'ring-2 ring-barber' : 'ring-white/10 hover:ring-white/25',
                            ]"
                        >
                            <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-left" @click="pickBarber(b.id)">
                                <Avatar :src="b.photo_url" :name="b.name" size="size-14 text-lg" rounded="rounded-xl" />
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{ b.name }}</span>
                                    <span v-if="b.specialty" class="block truncate text-xs text-graphite">{{ b.specialty }}</span>
                                    <CalificacionEstrellas v-if="b.rating" :value="b.rating" :count="b.reviews_count" size="size-3.5" />
                                </span>
                            </button>
                            <Link :href="route('barbers.show', b.id)" class="tap shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-steel hover:bg-steel-light">Portafolio</Link>
                        </div>
                    </div>
                </section>
            </Transition>

            <!-- 3. Día -->
            <Transition name="page">
                <section v-if="form.servicio_id && form.barbero_id" ref="stepDay" class="scroll-mt-[calc(6.5rem+env(safe-area-inset-top,0px))]">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-graphite uppercase">{{ isReschedule ? '1' : '3' }} · Día</h2>
                    <div class="-mx-4 flex snap-x gap-2 overflow-x-auto px-4 pb-2">
                        <button
                            v-for="d in days"
                            :key="d"
                            type="button"
                            :class="[
                                'flex w-16 shrink-0 snap-start flex-col items-center rounded-2xl py-3 transition duration-150',
                                date === d ? 'bg-neon text-ink shadow-glow' : 'bg-white/[0.05] text-fg ring-1 ring-white/10 hover:ring-white/25',
                            ]"
                            @click="pickDate(d)"
                        >
                            <span class="text-xs capitalize opacity-70">{{ dayParts(d).weekday }}</span>
                            <span class="text-xl font-bold">{{ dayParts(d).day }}</span>
                            <span class="text-xs capitalize opacity-70">{{ dayParts(d).month }}</span>
                        </button>
                    </div>
                </section>
            </Transition>

            <!-- 4. Hora -->
            <Transition name="page">
                <section v-if="form.servicio_id && form.barbero_id && date" ref="stepHour" class="scroll-mt-[calc(6.5rem+env(safe-area-inset-top,0px))]">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-graphite uppercase">{{ isReschedule ? '2' : '4' }} · Hora</h2>

                    <div v-if="loadingSlots" class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                        <div v-for="n in 12" :key="n" class="h-11 animate-pulse rounded-2xl bg-cream-dark" />
                    </div>

                    <EstadoVacio v-else-if="!currentSlots.length" title="No hay horarios libres este día" text="Prueba con otro día u otro barbero." />

                    <div v-else class="space-y-4">
                        <div v-for="group in [{ name: 'Mañana', items: morning }, { name: 'Tarde', items: afternoon }]" :key="group.name">
                            <template v-if="group.items.length">
                                <p class="mb-2 text-sm text-graphite">{{ group.name }}</p>
                                <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                    <button
                                        v-for="slot in group.items"
                                        :key="slot.start"
                                        type="button"
                                        :class="[
                                            'h-11 rounded-2xl text-sm font-semibold transition duration-150 active:scale-95',
                                            form.inicia_en === slot.start ? 'bg-neon text-ink shadow-glow' : 'bg-white/[0.05] ring-1 ring-white/10 hover:ring-steel',
                                        ]"
                                        :aria-pressed="form.inicia_en === slot.start"
                                        @click="form.inicia_en = slot.start"
                                    >
                                        {{ slot.label }}
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>
            </Transition>

            <section v-if="form.inicia_en && !isReschedule">
                <label class="label" for="notes">Nota para el barbero (opcional)</label>
                <textarea id="notes" v-model="form.notes" rows="2" class="input" placeholder="Ej: degradado bajo, traigo foto de referencia" />
            </section>
        </div>

        <!-- Resumen (fijo abajo en móvil, lateral en escritorio) -->
        <aside class="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-ink/80 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))] pr-[max(1rem,env(safe-area-inset-right))] backdrop-blur-2xl lg:sticky lg:top-28 lg:self-start lg:rounded-[2rem] lg:border lg:border-white/15 lg:bg-white/[0.07] lg:p-7 lg:shadow-glass">
            <h3 class="hidden font-display text-4xl tracking-wide text-white/90 uppercase lg:block">Resumen</h3>
            <dl class="hidden space-y-3 text-sm lg:mt-4 lg:block">
                <div class="flex justify-between gap-4"><dt class="text-muted">Servicio</dt><dd class="text-right">{{ service?.name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Barbero</dt><dd class="text-right">{{ barber?.name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Fecha</dt><dd class="text-right">{{ form.inicia_en ? longDate(form.inicia_en) : '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Hora</dt><dd class="text-right">{{ form.inicia_en ? time(form.inicia_en) : '—' }}</dd></div>
                <div class="flex items-end justify-between gap-4 border-t border-white/10 pt-4 text-base font-semibold"><dt>Total</dt><dd class="font-display text-4xl leading-none tracking-wide text-neon">{{ service ? money(service.price) : '—' }}</dd></div>
            </dl>
            <div class="flex items-center gap-4 lg:mt-6 lg:block">
                <div class="min-w-0 flex-1 text-sm lg:hidden">
                    <p class="truncate font-semibold">{{ service?.name ?? 'Elige un servicio' }}</p>
                    <p class="text-graphite">{{ form.inicia_en ? `${time(form.inicia_en)} · ${money(service?.price)}` : 'Sin horario' }}</p>
                </div>
                <BotonApp :disabled="!form.inicia_en" :loading="form.processing" class="lg:w-full" @click="submit">
                    {{ isReschedule ? 'Confirmar cambio' : 'Confirmar reserva' }}
                </BotonApp>
            </div>
        </aside>
    </div>
    <div class="h-[calc(6rem+env(safe-area-inset-bottom,0px))] lg:hidden" />
</template>
