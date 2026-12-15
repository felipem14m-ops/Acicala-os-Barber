<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import InsigniaEstado from '@/Components/InsigniaEstado.vue';
import Cargando from '@/Components/Cargando.vue';
import ChipCliente from '@/Components/ChipCliente.vue';
import FichaCliente from '@/Components/FichaCliente.vue';
import { useAvisos } from '@/Composables/useAvisos';
import { money, time, longDate, addDays, todayISO } from '@/Composables/formato';

const props = defineProps({ view: String, date: String, from: String, to: String, appointments: Array, clients: { type: Object, default: () => ({}) }, profileActive: { type: Boolean, default: true } });
const toast = useAvisos();
const loading = ref(false);

const go = (params) =>
    router.get(route('barber.agenda'), { view: props.view, date: props.date, ...params }, {
        preserveState: true,
        preserveScroll: true,
        only: ['view', 'date', 'from', 'to', 'appointments', 'clients'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });

// Ficha del cliente (modal).
const sheet = ref(null);
const openSheet = (a) => (sheet.value = { client: props.clients[a.client.id] ?? { ...a.client, visits: 0, no_shows: 0, cancellations: 0, total_spent: 0, history: [] }, appointment: a });

const step = (dir) => go({ date: addDays(props.date, dir * (props.view === 'week' ? 7 : 1)) });

// Agrupa por día (para la vista semanal).
const grouped = computed(() => {
    const map = {};
    for (const a of props.appointments) (map[a.inicia_en.slice(0, 10)] ??= []).push(a);
    return Object.entries(map);
});

const summary = computed(() => ({
    total: props.appointments.length,
    income: props.appointments.filter((a) => a.status === 'completed').reduce((s, a) => s + a.price, 0),
}));

const labels = { completed: 'Atendida', no_show: 'No asistió', confirmed: 'Confirmada' };
const mark = (a, status) =>
    router.patch(route('appointments.status', a.id), { status }, {
        preserveScroll: true,
        optimistic: (p) => ({
            appointments: p.appointments.map((x) => (x.id === a.id ? { ...x, status, status_label: labels[status] } : x)),
        }),
        onError: (errors) => toast.error(errors.status ?? 'No se pudo actualizar la cita.'),
    });
</script>

<template>
    <Head title="Agenda" />

    <div v-if="!profileActive" class="mb-6 rounded-2xl bg-steel-light p-4 text-sm text-mint ring-1 ring-steel/20">
        <p class="font-semibold">Tu perfil aún no está activo para recibir reservas.</p>
        <p class="mt-1">El administrador debe activarte y asignarte servicios. Mientras tanto, completa tu
            <Link :href="route('barber.profile.edit')" class="font-semibold underline">perfil y portafolio</Link>.</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Agenda</h1>
            <p class="mt-1 text-graphite">
                {{ view === 'week' ? `Semana del ${longDate(from + 'T12:00:00').toLowerCase()}` : longDate(date + 'T12:00:00') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <Cargando v-if="loading" class="size-4 text-graphite" />
            <div class="inline-flex rounded-2xl bg-cream-dark p-1">
                <button v-for="v in ['day', 'week']" :key="v" :class="['min-h-10 rounded-xl px-3 py-2 text-sm font-medium sm:min-h-0 sm:py-1.5', view === v ? 'bg-white/[0.05] shadow-sm' : 'text-graphite']" @click="go({ view: v })">
                    {{ v === 'day' ? 'Día' : 'Semana' }}
                </button>
            </div>
            <button class="grid size-11 place-items-center rounded-2xl bg-white/[0.05] text-lg ring-1 ring-white/10" aria-label="Anterior" @click="step(-1)">‹</button>
            <button class="min-h-11 rounded-2xl bg-white/[0.05] px-3 py-2 text-sm ring-1 ring-white/10" @click="go({ date: todayISO() })">Hoy</button>
            <button class="grid size-11 place-items-center rounded-2xl bg-white/[0.05] text-lg ring-1 ring-white/10" aria-label="Siguiente" @click="step(1)">›</button>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:max-w-md">
        <div class="card"><p class="text-sm text-graphite">Citas</p><p class="text-2xl font-bold">{{ summary.total }}</p></div>
        <div class="card"><p class="text-sm text-graphite">Atendido</p><p class="text-2xl font-bold text-barber">{{ money(summary.income) }}</p></div>
    </div>

    <div :class="['mt-6 space-y-6 transition-opacity', loading && 'opacity-60']">
        <EstadoVacio v-if="!appointments.length" title="Sin citas en este período" />
        <section v-for="[day, items] in grouped" :key="day">
            <h2 v-if="view === 'week'" class="mb-2 text-sm font-semibold tracking-wide text-graphite uppercase">{{ longDate(day + 'T12:00:00') }}</h2>
            <div class="space-y-2">
                <article v-for="a in items" :key="a.id" class="card flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
                    <div class="flex shrink-0 items-baseline gap-2 border-l-4 border-steel pl-3 whitespace-nowrap sm:block sm:w-28">
                        <p class="font-bold">{{ time(a.inicia_en) }}</p>
                        <p class="text-xs text-graphite">hasta {{ time(a.termina_en) }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <ChipCliente :client="a.client" :insight="clients[a.client.id]" @open="openSheet(a)">
                            <span class="mt-0.5 flex flex-wrap items-center gap-2 text-sm text-graphite">
                                {{ a.service.name }} · {{ money(a.price) }}<span v-if="a.client.phone"> · {{ a.client.phone }}</span>
                                <InsigniaEstado :status="a.status" :label="a.status_label" />
                            </span>
                        </ChipCliente>
                        <p v-if="a.notes" class="mt-2 text-sm text-steel italic">“{{ a.notes }}”</p>
                        <p v-if="clients[a.client.id]?.favorite_service && clients[a.client.id].favorite_service !== a.service.name" class="mt-1 text-xs text-muted">Suele pedir: {{ clients[a.client.id].favorite_service }}</p>
                    </div>
                    <button class="btn-ghost hidden !px-3 !py-1.5 text-xs sm:inline-flex" @click="openSheet(a)">Ver ficha</button>
                    <p v-if="new Date(a.inicia_en) > new Date() && a.status === 'confirmed'" class="text-xs text-graphite">Podrás marcarla a la hora de la cita</p>
                    <div v-else class="grid grid-cols-2 gap-2 sm:flex">
                        <button
                            :class="['min-h-11 rounded-full px-4 py-2 text-sm font-semibold transition sm:min-h-0', a.status === 'completed' ? 'bg-neon text-ink' : 'bg-white/[0.05] ring-1 ring-white/10 hover:ring-neon']"
                            @click="mark(a, a.status === 'completed' ? 'confirmed' : 'completed')"
                        >✓ Atendida</button>
                        <button
                            :class="['min-h-11 rounded-full px-4 py-2 text-sm font-semibold transition sm:min-h-0', a.status === 'no_show' ? 'bg-danger text-white' : 'bg-white/[0.05] ring-1 ring-white/10 hover:ring-danger']"
                            @click="mark(a, a.status === 'no_show' ? 'confirmed' : 'no_show')"
                        >No asistió</button>
                    </div>
                </article>
            </div>
        </section>
    </div>

    <FichaCliente :client="sheet?.client" :appointment="sheet?.appointment" @close="sheet = null" />
</template>
