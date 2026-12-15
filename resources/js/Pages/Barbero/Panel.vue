<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import InsigniaEstado from '@/Components/InsigniaEstado.vue';
import ChipCliente from '@/Components/ChipCliente.vue';
import GraficoRendimiento from '@/Components/GraficoRendimiento.vue';
import FichaCliente from '@/Components/FichaCliente.vue';
import { useAvisos } from '@/Composables/useAvisos';
import { money, time, shortDate, dayParts } from '@/Composables/formato';

const props = defineProps({ barber: Object, stats: Object, daily: Array, upcoming: Array, toClose: Array, performance: Object, porcentaje_comision: { type: Number, default: 50 }, pendingPayout: Object, clients: { type: Object, default: () => ({}) } });

const sheet = ref(null);
const openSheet = (a) => (sheet.value = { client: props.clients[a.client.id] ?? { ...a.client, visits: 0, no_shows: 0, cancellations: 0, total_spent: 0, history: [] }, appointment: a });
const toast = useAvisos();

const firstName = computed(() => props.barber.name.split(' ')[0]);
const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches';
});

const tiles = computed(() => [
    { label: 'Citas hoy', value: props.stats.today_appointments, hint: `${props.stats.today_cuts} ya atendidas` },
    { label: 'Tu ganancia hoy', value: money(props.stats.earnings_today), accent: true },
    { label: 'Esta semana', value: money(props.stats.earnings_week) },
    { label: 'Este mes', value: money(props.stats.earnings_month), hint: `Tu ${props.porcentaje_comision}% de cada corte` },
]);


const metrics = [
    { key: 'barbers', label: 'Tu ganancia', color: '#22e36b', money: true },
    { key: 'income', label: 'Cobrado a clientes', color: '#7dd3fc', money: true, dashed: true },
    { key: 'cuts', label: 'Cortes', color: '#e5e7eb', hidden: true },
];

const started = (a) => new Date(a.inicia_en) <= new Date();
const busy = ref(null);
const mark = (a, status) => {
    busy.value = a.id;
    router.patch(route('appointments.status', a.id), { status }, {
        preserveScroll: true,
        onError: (errors) => toast.error(errors.status ?? 'No se pudo actualizar la cita.'),
        onFinish: () => (busy.value = null),
    });
};
</script>

<template>
    <Head title="Mi panel" />

    <!-- Encabezado con la foto del barbero -->
    <section class="flex flex-wrap items-center gap-5 rounded-3xl bg-white/[0.07] backdrop-blur-xl ring-1 ring-white/10 p-6 text-white sm:p-8">
        <Avatar :src="barber.photo_url" :name="barber.name" size="size-20 text-2xl sm:size-24" rounded="rounded-3xl" class="ring-4 ring-white/10" />
        <div class="min-w-0 flex-1">
            <p class="text-sm text-white/60">{{ greeting }},</p>
            <h1 class="page-title">{{ firstName }}</h1>
            <p v-if="barber.specialty" class="text-sm text-white/70">{{ barber.specialty }}</p>
            <CalificacionEstrellas v-if="barber.rating" :value="barber.rating" :count="barber.reviews_count" class="mt-1 [&_.text-graphite]:text-white/60" />
        </div>
        <div class="flex flex-wrap gap-2">
            <Link :href="route('barber.agenda')" class="btn-primary">Ver agenda</Link>
            <Link :href="route('barber.profile.edit')" class="rounded-2xl px-4 py-2.5 text-sm font-semibold ring-1 ring-white/25 transition hover:bg-white/10">Mi perfil</Link>
        </div>
    </section>

    <div v-if="barber.activo === false" class="mt-4 rounded-2xl bg-steel-light p-4 text-sm text-mint ring-1 ring-steel/20">
        Tu perfil aún no está activo para recibir reservas. El administrador debe activarte y asignarte servicios.
    </div>

    <!-- Indicadores -->
    <section class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div v-for="t in tiles" :key="t.label" class="card">
            <p class="text-sm text-graphite">{{ t.label }}</p>
            <p :class="['mt-1 text-2xl font-bold tracking-tight', t.accent && 'text-barber']">{{ t.value }}</p>
            <p v-if="t.hint" class="mt-0.5 text-xs text-graphite">{{ t.hint }}</p>
        </div>
    </section>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        <!-- Rendimiento propio -->
        <div class="min-w-0 space-y-6">
            <GraficoRendimiento :data="performance" :metrics="metrics" title="Tu rendimiento" subtitle="Solo tus cortes atendidos. Tu ganancia es tu % de comisión." />

            <!-- Comisión y lo pendiente por cobrar -->
            <section class="card grid gap-4 sm:grid-cols-[1fr_auto] sm:items-center">
                <div>
                    <p class="overline-label">Tu comisión</p>
                    <div class="mt-2 h-3 overflow-hidden rounded-full bg-[#7dd3fc]/40">
                        <div class="h-full rounded-full bg-gradient-to-r from-jade to-neon" :style="{ width: `${porcentaje_comision}%` }" />
                    </div>
                    <p class="mt-2 text-sm text-muted"><strong class="text-neon">{{ porcentaje_comision }}% para ti</strong> · {{ 100 - porcentaje_comision }}% para la barbería</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 sm:text-right">
                    <p class="text-xs tracking-wide text-muted uppercase">Por cobrar</p>
                    <p class="text-2xl font-bold text-warn">{{ money(pendingPayout?.monto_barbero ?? 0) }}</p>
                    <p class="text-xs text-muted">{{ pendingPayout?.count ?? 0 }} cortes sin liquidar</p>
                    <Link :href="route('barber.earnings')" class="link mt-1 inline-block text-sm">Ver mis ganancias →</Link>
                </div>
            </section>
        </div>

        <!-- Próximas citas -->
        <section class="card">
            <div class="flex items-center justify-between">
                <h2 class="font-bold">Tus próximas citas</h2>
                <Link :href="route('barber.agenda', { view: 'week' })" class="link text-sm">Semana →</Link>
            </div>
            <EstadoVacio v-if="!upcoming.length" class="mt-4" title="No tienes citas próximas" />
            <ul v-else class="mt-3 divide-y divide-white/10">
                <li v-for="a in upcoming" :key="a.id" class="flex items-center gap-3 py-3">
                    <div class="w-20 shrink-0 text-center whitespace-nowrap">
                        <p class="font-bold">{{ time(a.inicia_en) }}</p>
                        <p class="text-xs text-graphite">{{ shortDate(a.inicia_en) }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <ChipCliente :client="a.client" :insight="clients[a.client.id]" size="size-9 text-xs" @open="openSheet(a)">
                            <span class="block truncate text-xs text-graphite">{{ a.service.name }} · {{ money(a.price) }}</span>
                        </ChipCliente>
                        <p v-if="a.notes" class="mt-1 truncate pl-12 text-xs text-steel italic">“{{ a.notes }}”</p>
                    </div>
                    <button
                        v-if="started(a)"
                        :disabled="busy === a.id"
                        class="shrink-0 rounded-lg bg-neon px-2.5 py-1.5 text-xs font-semibold text-ink hover:bg-[#3ff07f] disabled:opacity-50"
                        @click="mark(a, 'completed')"
                    >✓ Atendida</button>
                </li>
            </ul>
        </section>
    </div>

    <!-- Citas pasadas sin cerrar -->
    <section v-if="toClose.length" class="card mt-6 ring-2 ring-barber/30">
        <h2 class="font-bold">Citas pendientes por cerrar</h2>
        <p class="text-sm text-graphite">Ya pasaron. Márcalas para que tus ganancias y estadísticas queden al día.</p>
        <ul class="mt-3 divide-y divide-white/10">
            <li v-for="a in toClose" :key="a.id" class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <ChipCliente :client="a.client" :insight="clients[a.client.id]" size="size-9 text-xs" @open="openSheet(a)">
                        <span class="block text-xs text-graphite">{{ shortDate(a.inicia_en) }} · {{ time(a.inicia_en) }} · {{ a.service.name }}</span>
                    </ChipCliente>
                </div>
                <div class="flex gap-2">
                    <button :disabled="busy === a.id" class="rounded-lg bg-neon px-3 py-1.5 text-xs font-semibold text-ink hover:bg-[#3ff07f] disabled:opacity-50" @click="mark(a, 'completed')">✓ Atendida</button>
                    <button :disabled="busy === a.id" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-danger ring-1 ring-danger/30 hover:bg-danger/10 disabled:opacity-50" @click="mark(a, 'no_show')">No asistió</button>
                </div>
            </li>
        </ul>
    </section>

    <FichaCliente :client="sheet?.client" :appointment="sheet?.appointment" @close="sheet = null" />
</template>
