<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import InsigniaEstado from '@/Components/InsigniaEstado.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import GraficoRendimiento from '@/Components/GraficoRendimiento.vue';
import { money, time } from '@/Composables/formato';

const props = defineProps({ filters: Object, stats: Object, occupancy: Array, today: Array, performance: Object, split: Object });
const range = reactive({ ...props.filters });
const apply = () => router.get(route('admin.dashboard'), range, { preserveState: true, preserveScroll: true });

const cards = [
    { key: 'total', label: 'Citas en el período' },
    { key: 'upcoming', label: 'Por atender' },
    { key: 'completed', label: 'Atendidas' },
    { key: 'cancelled', label: 'Canceladas' },
    { key: 'no_show', label: 'No asistieron' },
];

const metrics = [
    { key: 'income', label: 'Ingresos', color: '#22e36b', money: true },
    { key: 'shop', label: 'Barbería', color: '#7dd3fc', money: true },
    { key: 'barbers', label: 'Barberos', color: '#fbbf24', money: true, dashed: true },
    { key: 'cuts', label: 'Cortes', color: '#e5e7eb', hidden: true },
];

const shopPct = computed(() => (props.split?.gross ? Math.round((props.split.monto_barberia / props.split.gross) * 100) : 0));
</script>

<template>
    <Head title="Panel" />
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="overline-label">Administración</p>
            <h1 class="page-title">Panel</h1>
        </div>
        <form class="grid w-full grid-cols-[1fr_auto_1fr] items-center gap-2 sm:flex sm:w-auto sm:flex-wrap" @submit.prevent="apply">
            <input v-model="range.from" type="date" class="input min-w-0 sm:w-40" aria-label="Desde" />
            <span class="text-center text-graphite">a</span>
            <input v-model="range.to" type="date" class="input min-w-0 sm:w-40" aria-label="Hasta" />
            <button class="btn-green col-span-3 sm:col-span-1">Aplicar</button>
        </form>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <div class="card col-span-2 border-neon/40! bg-gradient-to-br! from-neon/25 to-forest/30 text-fg sm:col-span-3 lg:col-span-1">
            <p class="text-sm text-white/60">Ingresos</p>
            <p class="mt-1 text-2xl font-bold">{{ money(stats.income) }}</p>
        </div>
        <div v-for="c in cards" :key="c.key" class="card">
            <p class="text-sm text-graphite">{{ c.label }}</p>
            <p class="mt-1 text-2xl font-bold">{{ stats[c.key] }}</p>
        </div>
    </div>

    <!-- Rendimiento de toda la barbería -->
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <GraficoRendimiento :data="performance" :metrics="metrics" title="Rendimiento de la barbería" subtitle="Cortes atendidos de todos los barberos. Toca las etiquetas para mostrar u ocultar." />

        <!-- Reparto del período -->
        <section class="card flex flex-col">
            <h2 class="font-bold">Reparto del período</h2>
            <p class="text-sm text-graphite">Según el % de comisión de cada barbero.</p>
            <div class="mt-5 h-3 overflow-hidden rounded-full bg-[#fbbf24]/70">
                <div class="h-full rounded-full bg-[#7dd3fc] transition-all duration-700" :style="{ width: `${shopPct}%` }" />
            </div>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-2">
                    <dt class="flex items-center gap-2 text-muted"><span class="size-2.5 rounded-full bg-[#7dd3fc]" /> Barbería · {{ shopPct }}%</dt>
                    <dd class="font-bold text-fg/95">{{ money(split.monto_barberia) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="flex items-center gap-2 text-muted"><span class="size-2.5 rounded-full bg-[#fbbf24]" /> Barberos · {{ 100 - shopPct }}%</dt>
                    <dd class="font-bold text-fg/95">{{ money(split.monto_barbero) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-white/10 pt-3">
                    <dt class="text-muted">Ya pagado a barberos</dt>
                    <dd class="font-semibold text-neon/90">{{ money(split.paid) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-muted">Pendiente por pagar</dt>
                    <dd class="font-semibold text-warn">{{ money(split.pending) }}</dd>
                </div>
            </dl>
            <Link :href="route('admin.payments.index')" class="btn-glass mt-auto w-full !py-2.5 text-sm">Ir a pagos de barberos</Link>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <h2 class="font-semibold">Ocupación por barbero</h2>
            <div class="mt-4 space-y-4">
                <div v-for="o in occupancy" :key="o.barber">
                    <div class="flex flex-wrap justify-between gap-x-3 text-sm">
                        <span class="font-medium">{{ o.barber }}</span>
                        <span class="text-graphite">{{ o.percent }}% · {{ Math.round(o.booked_minutes / 60) }} h de {{ Math.round(o.available_minutes / 60) }} h</span>
                    </div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-cream-dark">
                        <div class="h-full rounded-full bg-steel transition-all duration-500" :style="{ width: `${Math.min(o.percent, 100)}%` }" />
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2 class="font-semibold">Citas de hoy</h2>
            <EstadoVacio v-if="!today.length" class="mt-4" title="No hay citas para hoy" />
            <ul class="mt-4 divide-y divide-white/10">
                <li v-for="a in today" :key="a.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5 text-sm">
                    <span class="w-20 shrink-0 font-bold whitespace-nowrap text-neon">{{ time(a.inicia_en) }}</span>
                    <span class="min-w-0 flex-1">{{ a.client.name }} · {{ a.service.name }} <span class="text-graphite">con {{ a.barber.name }}</span></span>
                    <InsigniaEstado :status="a.status" :label="a.status_label" />
                </li>
            </ul>
        </section>
    </div>
</template>
