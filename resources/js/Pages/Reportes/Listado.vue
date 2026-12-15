<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import GraficoBarras from '@/Components/GraficoBarras.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import InsigniaEstado from '@/Components/InsigniaEstado.vue';
import { money, todayISO, addDays } from '@/Composables/formato';

const props = defineProps({ scope: { type: String, default: 'admin' }, filters: Object, barbers: Array, report: Object });

// Admin: toda la barbería (con filtro por barbero). Barbero: solo sus números.
const isAdmin = computed(() => props.scope === 'admin');
const base = computed(() => (isAdmin.value ? 'admin' : 'barber'));

// --- Filtros ---
const from = ref(props.filters.from);
const to = ref(props.filters.to);
const barber = ref(props.filters.barbero_id ?? '');
const loading = ref(false);
const errors = ref({});

const query = () => ({ from: from.value, to: to.value, ...(barber.value ? { barbero_id: barber.value } : {}) });
const apply = () =>
    router.get(route(`${base.value}.reports.index`), query(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['filters', 'report'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
        onError: (e) => (errors.value = e),
        onSuccess: () => (errors.value = {}),
    });

const today = todayISO();
const first = (d) => d.slice(0, 8) + '01';
const lastOfMonth = (iso) => {
    const d = new Date(`${iso.slice(0, 7)}-01T12:00:00`);
    d.setMonth(d.getMonth() + 1, 0);
    return d.toISOString().slice(0, 10);
};
const monday = (iso) => {
    const d = new Date(`${iso}T12:00:00`);
    return addDays(iso, -((d.getDay() + 6) % 7));
};
const prevMonth = addDays(first(today), -1);
const presets = [
    { label: 'Hoy', from: today, to: today },
    { label: 'Esta semana', from: monday(today), to: addDays(monday(today), 6) },
    { label: 'Este mes', from: first(today), to: lastOfMonth(today) },
    { label: 'Mes pasado', from: first(prevMonth), to: prevMonth },
    { label: 'Últimos 90 días', from: addDays(today, -89), to: today },
    { label: 'Este año', from: `${today.slice(0, 4)}-01-01`, to: `${today.slice(0, 4)}-12-31` },
];
const usePreset = (p) => {
    from.value = p.from;
    to.value = p.to;
    apply();
};
const isPreset = (p) => p.from === props.filters.from && p.to === props.filters.to;

const exportUrl = (type) => route(`${base.value}.reports.${type}`, { from: props.filters.from, to: props.filters.to, ...(props.filters.barbero_id ? { barbero_id: props.filters.barbero_id } : {}) });

// --- Datos para la vista ---
const s = computed(() => props.report.summary);
const pct = (v) => `${Number(v).toLocaleString('es-CO', { maximumFractionDigits: 1 })}%`;
const groupLabel = computed(() => ({ day: 'día', week: 'semana', month: 'mes' })[props.report.income_series.group]);
const incomePoints = computed(() =>
    props.report.income_series.points.map((p) => ({ label: p.label, value: p.income, detail: `${p.cuts} ${p.cuts === 1 ? 'corte' : 'cortes'}` })),
);
const weekdayPoints = computed(() => props.report.by_weekday.map((d) => ({ label: d.label.slice(0, 3), value: d.count, detail: d.label })));
const hourPoints = computed(() => props.report.by_hour.map((h) => ({ label: h.label, value: h.count })));
const maxService = computed(() => Math.max(1, ...props.report.top_services.map((r) => r.count)));
const hasData = computed(() => s.value.appointments > 0);

const tab = ref(props.scope === 'admin' ? 'barbers' : 'services');
const tabs = computed(() => [
    ...(isAdmin.value ? [{ k: 'barbers', l: 'Barberos' }] : []),
    { k: 'services', l: 'Servicios' },
    { k: 'clients', l: 'Clientes frecuentes' },
    { k: 'times', l: 'Días y horas' },
    { k: 'ratings', l: 'Calificaciones' },
    { k: 'products', l: 'Productos' },
]);
const products = computed(() => props.report.products);
const shopPct = computed(() => (s.value.income ? Math.round((s.value.shop_earnings / s.value.income) * 100) : 0));
</script>

<template>
    <Head :title="isAdmin ? 'Reportes' : 'Mi rendimiento'" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="overline-label">{{ isAdmin ? 'Administración' : 'Tus números' }}</p>
            <h1 class="page-title">{{ isAdmin ? 'Reportes' : 'Mi rendimiento' }}</h1>
            <p class="mt-1 text-sm text-graphite">{{ isAdmin ? 'Ingresos y citas atendidas según la fecha de la cita.' : 'Solo tus cortes, clientes y calificaciones. Descárgalo en PDF o Excel.' }}</p>
        </div>
        <div class="flex gap-2">
            <a :href="exportUrl('pdf')" class="inline-flex items-center gap-2 rounded-2xl bg-white/[0.05] px-4 py-2.5 text-sm font-semibold ring-1 ring-white/15 transition hover:ring-barber">
                <span class="rounded bg-barber px-1.5 py-0.5 text-[10px] font-bold text-ink">PDF</span> Descargar
            </a>
            <a :href="exportUrl('excel')" class="inline-flex items-center gap-2 rounded-2xl bg-white/[0.05] px-4 py-2.5 text-sm font-semibold ring-1 ring-white/15 transition hover:ring-neon">
                <span class="rounded bg-[#3ff07f] px-1.5 py-0.5 text-[10px] font-bold text-ink">XLS</span> Excel
            </a>
        </div>
    </div>

    <!-- Filtros: una sola fila sobre los gráficos -->
    <section class="card mt-6">
        <div class="flex flex-wrap gap-2">
            <button
                v-for="p in presets"
                :key="p.label"
                :class="['min-h-10 rounded-lg px-3 py-2 text-sm font-medium transition sm:min-h-0 sm:py-1.5', isPreset(p) ? 'bg-neon/15 text-mint ring-1 ring-neon/50' : 'bg-cream-dark/60 text-graphite hover:bg-cream-dark']"
                @click="usePreset(p)"
            >
                {{ p.label }}
            </button>
        </div>
        <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="apply">
            <div>
                <label class="label" for="from">Desde</label>
                <input id="from" v-model="from" type="date" class="input" required />
            </div>
            <div>
                <label class="label" for="to">Hasta</label>
                <input id="to" v-model="to" type="date" class="input" :min="from" required />
            </div>
            <div v-if="isAdmin" class="min-w-48">
                <label class="label" for="barber">Barbero</label>
                <select id="barber" v-model="barber" class="input" @change="apply">
                    <option value="">Todos</option>
                    <option v-for="b in barbers" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </div>
            <button type="submit" class="btn-green">Aplicar</button>
            <span v-if="loading" class="text-sm text-graphite">Calculando…</span>
        </form>
        <p v-if="errors.to || errors.from" class="mt-2 text-sm text-danger">{{ errors.to || errors.from }}</p>
    </section>

    <div :class="['transition-opacity', loading && 'opacity-60']">
        <!-- Indicadores -->
        <section class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="card">
                <p class="text-sm text-graphite">Ingresos</p>
                <p class="mt-1 text-2xl font-bold tracking-tight text-barber">{{ money(s.income) }}</p>
                <p class="text-xs text-graphite">Ticket promedio {{ money(s.avg_ticket) }}</p>
            </div>
            <div class="card">
                <p class="text-sm text-graphite">Citas atendidas</p>
                <p class="mt-1 text-2xl font-bold tracking-tight">{{ s.completed }} <span class="text-base font-medium text-graphite">/ {{ s.appointments }}</span></p>
                <p class="text-xs text-graphite">{{ s.unique_clients }} clientes<span v-if="isAdmin"> · {{ s.new_clients }} nuevos</span></p>
            </div>
            <div class="card">
                <p class="text-sm text-graphite">Cancelaciones · No asistió</p>
                <p class="mt-1 text-2xl font-bold tracking-tight">{{ s.cancelled }} · {{ s.no_show }}</p>
                <p class="text-xs text-graphite">{{ pct(s.cancellation_rate) }} · {{ pct(s.no_show_rate) }} de las citas</p>
                <p v-if="s.lost_income" class="text-xs font-medium text-danger">{{ money(s.lost_income) }} perdidos por inasistencias</p>
            </div>
            <div class="card">
                <p class="text-sm text-graphite">Calificación</p>
                <p class="mt-1 text-2xl font-bold tracking-tight">{{ s.rating ?? '—' }}</p>
                <CalificacionEstrellas v-if="s.rating" :value="s.rating" :count="s.reviews" size="size-3.5" />
                <p v-else class="text-xs text-graphite">Sin calificaciones en el período</p>
            </div>
        </section>

        <!-- Reparto (comisiones) -->
        <section class="card mt-3 grid gap-4 sm:grid-cols-[1fr_auto_auto] sm:items-center">
            <div>
                <p class="text-sm text-graphite">{{ isAdmin ? 'Reparto de lo cobrado' : 'Tu parte de lo cobrado' }}</p>
                <div class="mt-2 h-3 overflow-hidden rounded-full bg-[#7dd3fc]/40">
                    <div class="h-full rounded-full bg-gradient-to-r from-jade to-neon transition-all duration-500" :style="{ width: `${100 - shopPct}%` }" />
                </div>
            </div>
            <div class="sm:text-right">
                <p class="text-xs text-muted">{{ isAdmin ? 'Barberos' : 'Tu ganancia' }} · {{ 100 - shopPct }}%</p>
                <p class="text-xl font-bold text-neon">{{ money(s.barber_earnings) }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs text-muted">Barbería · {{ shopPct }}%</p>
                <p class="text-xl font-bold text-[#7dd3fc]">{{ money(s.shop_earnings) }}</p>
            </div>
        </section>

        <EstadoVacio v-if="!hasData" class="mt-6" title="No hay citas en este período" text="Prueba con otro rango de fechas o con todos los barberos." />

        <template v-else>
            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
                <!-- Ingresos en el tiempo -->
                <section class="card">
                    <h2 class="font-bold">Ingresos por {{ groupLabel }}</h2>
                    <p class="text-sm text-graphite">Toca o pasa el cursor por una barra para ver el detalle.</p>
                    <GraficoBarras class="mt-6" :points="incomePoints" :format="money" :aria-label="`Ingresos por ${groupLabel}`" />
                </section>

                <!-- Estados -->
                <section class="card">
                    <h2 class="font-bold">Citas por estado</h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="r in report.by_status" :key="r.status">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <InsigniaEstado :status="r.status" :label="r.label" />
                                <span><strong>{{ r.count }}</strong> <span class="text-graphite">· {{ pct(r.percent) }}</span></span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-cream-dark">
                                <div class="h-full rounded-full bg-gradient-to-r from-jade to-neon transition-all duration-500" :style="{ width: `${r.percent}%` }" />
                            </div>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Detalle por pestañas -->
            <section class="card mt-6">
                <div class="-mx-1 flex gap-1 overflow-x-auto pb-1">
                    <button
                        v-for="t in tabs"
                        :key="t.k"
                        :class="['min-h-10 shrink-0 rounded-lg px-3 py-2 text-sm font-medium transition', tab === t.k ? 'bg-neon/15 text-mint ring-1 ring-neon/50' : 'text-graphite hover:bg-cream-dark']"
                        @click="tab = t.k"
                    >
                        {{ t.l }}
                    </button>
                </div>

                <Transition name="fade" mode="out-in">
                    <!-- Barberos -->
                    <div v-if="tab === 'barbers'" key="barbers" class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[960px] text-sm">
                            <thead class="text-left text-xs tracking-wide text-graphite uppercase">
                                <tr class="border-b border-white/10">
                                    <th class="py-2 pr-3">Barbero</th>
                                    <th class="py-2 pr-3 text-right">Cortes</th>
                                    <th class="py-2 pr-3 text-right">Ingresos</th>
                                    <th class="py-2 pr-3 text-right">Comisión</th>
                                    <th class="py-2 pr-3 text-right">Al barbero</th>
                                    <th class="py-2 pr-3 text-right">Barbería</th>
                                    <th class="py-2 pr-3 text-right">Ticket</th>
                                    <th class="py-2 pr-3 text-right">Cancel.</th>
                                    <th class="py-2 pr-3 text-right">No asistió</th>
                                    <th class="py-2 pr-3">Calificación</th>
                                    <th class="py-2 w-48">Ocupación de agenda</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                <tr v-for="b in report.by_barber" :key="b.barber">
                                    <td class="py-3 pr-3 font-medium">{{ b.barber }} <span v-if="!b.active" class="text-xs text-graphite">(inactivo)</span></td>
                                    <td class="py-3 pr-3 text-right">{{ b.cuts }}</td>
                                    <td class="py-3 pr-3 text-right font-semibold">{{ money(b.income) }}</td>
                                    <td class="py-3 pr-3 text-right text-muted">{{ b.porcentaje_comision }}%</td>
                                    <td class="py-3 pr-3 text-right text-neon">{{ money(b.barber_earnings) }}</td>
                                    <td class="py-3 pr-3 text-right text-[#7dd3fc]">{{ money(b.shop_earnings) }}</td>
                                    <td class="py-3 pr-3 text-right">{{ money(b.avg_ticket) }}</td>
                                    <td class="py-3 pr-3 text-right">{{ b.cancelled }}</td>
                                    <td class="py-3 pr-3 text-right">{{ b.no_show }}</td>
                                    <td class="py-3 pr-3"><CalificacionEstrellas v-if="b.rating" :value="b.rating" :count="b.reviews" size="size-3.5" /><span v-else class="text-graphite">—</span></td>
                                    <td class="py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-cream-dark">
                                                <div class="h-full rounded-full bg-steel" :style="{ width: `${Math.min(100, b.occupancy)}%` }" />
                                            </div>
                                            <span class="w-12 text-right text-xs font-medium">{{ pct(b.occupancy) }}</span>
                                        </div>
                                        <p class="text-[11px] text-graphite">{{ b.booked_hours }} h de {{ b.available_hours }} h</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Servicios -->
                    <div v-else-if="tab === 'services'" key="services" class="mt-4">
                        <EstadoVacio v-if="!report.top_services.length" title="Sin servicios atendidos en el período" />
                        <ul v-else class="space-y-3">
                            <li v-for="(r, i) in report.top_services" :key="r.service" class="grid grid-cols-[1.5rem_1fr] gap-x-3 sm:grid-cols-[1.5rem_12rem_1fr_8rem]">
                                <span class="text-sm font-bold text-graphite">{{ i + 1 }}</span>
                                <span class="text-sm font-medium">{{ r.service }}</span>
                                <div class="col-start-2 flex items-center gap-2 sm:col-start-auto">
                                    <div class="h-3 flex-1 overflow-hidden rounded-r bg-cream-dark/60">
                                        <div class="h-full rounded-r bg-barber transition-all duration-500" :style="{ width: `${(r.count / maxService) * 100}%` }" />
                                    </div>
                                    <span class="w-24 text-xs text-graphite">{{ r.count }} · {{ pct(r.share) }}</span>
                                </div>
                                <span class="col-start-2 text-sm font-semibold sm:col-start-auto sm:text-right">{{ money(r.income) }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Clientes -->
                    <div v-else-if="tab === 'clients'" key="clients" class="mt-4 overflow-x-auto">
                        <EstadoVacio v-if="!report.frequent_clients.length" title="Sin clientes atendidos en el período" />
                        <table v-else class="w-full min-w-[640px] text-sm">
                            <thead class="text-left text-xs tracking-wide text-graphite uppercase">
                                <tr class="border-b border-white/10">
                                    <th class="py-2 pr-3">Cliente</th>
                                    <th class="py-2 pr-3">Celular</th>
                                    <th class="py-2 pr-3 text-right">Visitas</th>
                                    <th class="py-2 pr-3 text-right">Gastado</th>
                                    <th class="py-2 pr-3 text-right">No asistió</th>
                                    <th class="py-2 pr-3 text-right">Canceló</th>
                                    <th class="py-2 text-right">Última visita</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                <tr v-for="c in report.frequent_clients" :key="c.email ?? c.name">
                                    <td class="py-2.5 pr-3"><p class="font-medium">{{ c.name }}</p><p class="text-xs text-graphite">{{ c.email }}</p></td>
                                    <td class="py-2.5 pr-3">{{ c.phone || '—' }}</td>
                                    <td class="py-2.5 pr-3 text-right font-semibold">{{ c.visits }}</td>
                                    <td class="py-2.5 pr-3 text-right">{{ money(c.spent) }}</td>
                                    <td :class="['py-2.5 pr-3 text-right', c.no_show >= 2 && 'font-semibold text-danger']">{{ c.no_show }}</td>
                                    <td class="py-2.5 pr-3 text-right">{{ c.cancelled }}</td>
                                    <td class="py-2.5 text-right">{{ c.last_visit ? new Date(c.last_visit + 'T12:00:00').toLocaleDateString('es-CO') : '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Días y horas -->
                    <div v-else-if="tab === 'times'" key="times" class="mt-4 grid gap-8 lg:grid-cols-2">
                        <div>
                            <h3 class="font-semibold">Cortes por día de la semana</h3>
                            <GraficoBarras class="mt-4" :points="weekdayPoints" color="bg-steel" height="h-44" aria-label="Cortes por día de la semana" :format="(v) => `${v} cortes`" />
                        </div>
                        <div>
                            <h3 class="font-semibold">Horas pico</h3>
                            <GraficoBarras v-if="hourPoints.length" class="mt-4" :points="hourPoints" color="bg-steel" height="h-44" aria-label="Cortes por hora" :format="(v) => `${v} cortes`" />
                            <p v-else class="mt-4 text-sm text-graphite">Sin datos.</p>
                        </div>
                    </div>

                    <!-- Productos -->
                    <div v-else-if="tab === 'products'" key="products" class="mt-4 space-y-6">
                        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                            <div class="rounded-2xl bg-white/[0.04] p-4"><p class="text-sm text-graphite">Ingresos por productos</p><p class="mt-1 text-xl font-bold text-neon">{{ money(products.summary.revenue) }}</p></div>
                            <div class="rounded-2xl bg-white/[0.04] p-4"><p class="text-sm text-graphite">Ventas</p><p class="mt-1 text-xl font-bold">{{ products.summary.sales }}</p></div>
                            <div class="rounded-2xl bg-white/[0.04] p-4"><p class="text-sm text-graphite">Unidades vendidas</p><p class="mt-1 text-xl font-bold">{{ products.summary.units_sold }}</p></div>
                            <div class="rounded-2xl bg-white/[0.04] p-4"><p class="text-sm text-graphite">Unidades que entraron</p><p class="mt-1 text-xl font-bold">{{ products.summary.units_in }}</p></div>
                        </div>
                        <EstadoVacio v-if="!products.movements.length" title="Sin movimientos de productos en el período" />
                        <template v-else>
                            <div class="grid gap-6 lg:grid-cols-2">
                                <div>
                                    <h3 class="font-semibold">Productos más vendidos</h3>
                                    <p v-if="!products.top_products.length" class="mt-3 text-sm text-graphite">Sin ventas.</p>
                                    <ul class="mt-3 divide-y divide-white/10 text-sm">
                                        <li v-for="p in products.top_products" :key="p.code" class="flex justify-between gap-3 py-2"><span><span class="font-mono text-xs text-neon/80">{{ p.code }}</span> {{ p.product }}</span><span class="shrink-0 text-graphite">{{ p.units }} u · <strong class="text-fg">{{ money(p.revenue) }}</strong></span></li>
                                    </ul>
                                </div>
                                <div v-if="isAdmin">
                                    <h3 class="font-semibold">Ventas por vendedor</h3>
                                    <p v-if="!products.by_seller.length" class="mt-3 text-sm text-graphite">Sin ventas.</p>
                                    <ul class="mt-3 divide-y divide-white/10 text-sm">
                                        <li v-for="p in products.by_seller" :key="p.seller" class="flex justify-between gap-3 py-2"><span>{{ p.seller }}</span><span class="shrink-0 text-graphite">{{ p.sales }} ventas · <strong class="text-fg">{{ money(p.revenue) }}</strong></span></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <h3 class="font-semibold">Movimientos de inventario</h3>
                                <table class="mt-3 w-full min-w-[720px] text-sm">
                                    <thead class="text-left text-xs tracking-wide text-graphite uppercase">
                                        <tr class="border-b border-white/10"><th class="py-2 pr-3">Fecha</th><th class="py-2 pr-3">Producto</th><th class="py-2 pr-3">Motivo</th><th class="py-2 pr-3 text-right">Cant.</th><th class="py-2 pr-3 text-right">Total</th><th class="py-2 pr-3 text-right">Stock</th><th class="py-2">Registró</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/10">
                                        <tr v-for="(m, i) in [...products.movements].reverse()" :key="i">
                                            <td class="py-2.5 pr-3 whitespace-nowrap text-graphite">{{ m.date }}</td>
                                            <td class="py-2.5 pr-3"><span class="font-mono text-xs text-neon/80">{{ m.code }}</span> {{ m.product }}</td>
                                            <td class="py-2.5 pr-3">{{ m.reason }}</td>
                                            <td :class="['py-2.5 pr-3 text-right font-semibold', m.type === 'in' ? 'text-neon' : 'text-danger']">{{ m.type === 'in' ? '+' : '−' }}{{ m.quantity }}</td>
                                            <td class="py-2.5 pr-3 text-right">{{ m.total ? money(m.total) : '—' }}</td>
                                            <td class="py-2.5 pr-3 text-right">{{ m.stock_final }}</td>
                                            <td class="py-2.5 text-graphite">{{ m.user || '—' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </template>
                    </div>

                    <!-- Calificaciones -->
                    <div v-else key="ratings" class="mt-4 grid gap-8 lg:grid-cols-[220px_1fr]">
                        <div class="text-center lg:text-left">
                            <p class="text-5xl font-bold">{{ report.ratings.average ?? '—' }}</p>
                            <CalificacionEstrellas v-if="report.ratings.average" :value="report.ratings.average" size="size-5" />
                            <p class="mt-1 text-sm text-graphite">{{ report.ratings.count }} reseñas en el período</p>
                        </div>
                        <ul class="space-y-2">
                            <li v-for="d in report.ratings.distribution" :key="d.stars" class="flex items-center gap-3 text-sm">
                                <span class="w-16">{{ d.stars }} ★</span>
                                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-cream-dark">
                                    <div class="h-full rounded-full bg-barber transition-all duration-500" :style="{ width: `${d.percent}%` }" />
                                </div>
                                <span class="w-20 text-right text-graphite">{{ d.count }} · {{ pct(d.percent) }}</span>
                            </li>
                        </ul>
                    </div>
                </Transition>
            </section>
        </template>
    </div>
</template>
