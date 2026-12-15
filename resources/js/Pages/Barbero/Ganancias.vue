<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import { money, shortDate, time, todayISO } from '@/Composables/formato';

/** "Mis ganancias": mi %, lo ganado en el mes, lo pendiente por cobrar y mis pagos. */
const props = defineProps({ month: String, porcentaje_comision: Number, summary: Object, year: Object, pending: Object, pendingItems: Array, payouts: Array });

const monthLabel = (ym) => new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(new Date(`${ym}-15T12:00:00`));
const shiftMonth = (n) => {
    const d = new Date(`${props.month}-15T12:00:00`);
    d.setMonth(d.getMonth() + n);
    return d.toISOString().slice(0, 7);
};
const isCurrent = computed(() => props.month === todayISO().slice(0, 7));
const go = (m) => router.get(route('barber.earnings'), { month: m }, { preserveScroll: true, preserveState: true });
const dateOnly = (iso) => shortDate(`${iso}T12:00:00`);

// Ejemplo claro del reparto con un corte de $30.000.
const example = 30000;
</script>

<template>
    <Head title="Mis ganancias" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="overline-label">Tus números</p>
            <h1 class="page-title">Mis ganancias</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <Link :href="route('barber.reports.index')" class="btn-glass !py-2.5 text-sm">Ver mi reporte de rendimiento</Link>
        </div>
    </div>

    <!-- Comisión -->
    <section class="card mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr] lg:items-center">
        <div>
            <p class="text-sm text-muted">De cada corte que atiendes</p>
            <div class="mt-3 flex h-12 overflow-hidden rounded-2xl text-sm font-bold">
                <div class="flex items-center justify-center bg-gradient-to-r from-jade to-neon text-ink" :style="{ width: `${porcentaje_comision}%` }">
                    <span v-if="porcentaje_comision >= 15">{{ porcentaje_comision }}% tú</span>
                </div>
                <div class="flex flex-1 items-center justify-center bg-[#7dd3fc]/25 text-[#7dd3fc]">
                    <span v-if="100 - porcentaje_comision >= 15">{{ 100 - porcentaje_comision }}% barbería</span>
                </div>
            </div>
            <p class="mt-3 text-sm text-muted">
                Ejemplo: en un corte de {{ money(example) }} te quedan <strong class="text-neon">{{ money(Math.round((example * porcentaje_comision) / 100)) }}</strong>
                y la barbería recibe {{ money(example - Math.round((example * porcentaje_comision) / 100)) }}.
            </p>
            <p class="mt-1 text-xs text-soft">El % lo define el administrador. Tu parte de cada corte queda fija el día que lo marcas como atendido.</p>
        </div>
        <div class="rounded-3xl border border-warn/30 bg-warn/[0.06] p-5">
            <p class="text-xs tracking-wide text-muted uppercase">Pendiente por cobrar</p>
            <p class="mt-1 text-4xl font-bold text-warn">{{ money(pending.monto_barbero) }}</p>
            <p class="mt-1 text-sm text-muted">{{ pending.count }} cortes atendidos sin pagar<span v-if="pending.oldest"> desde el {{ dateOnly(pending.oldest) }}</span></p>
        </div>
    </section>

    <!-- Mes -->
    <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-display text-2xl tracking-wide uppercase">Resumen del mes</h2>
        <div class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] p-1">
            <button class="grid size-11 place-items-center rounded-full text-muted hover:bg-white/10 hover:text-fg" aria-label="Mes anterior" @click="go(shiftMonth(-1))">‹</button>
            <span class="inline-block min-w-36 text-center text-sm font-semibold first-letter:uppercase">{{ monthLabel(month) }}</span>
            <button class="grid size-11 place-items-center rounded-full text-muted hover:bg-white/10 hover:text-fg disabled:opacity-30" :disabled="isCurrent" aria-label="Mes siguiente" @click="go(shiftMonth(1))">›</button>
        </div>
    </div>
    <section class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card border-neon/30!">
            <p class="text-sm text-graphite">Tu ganancia</p>
            <p class="mt-1 text-2xl font-bold text-neon">{{ money(summary.monto_barbero) }}</p>
            <p class="text-xs text-graphite">{{ summary.cuts }} cortes</p>
        </div>
        <div class="card">
            <p class="text-sm text-graphite">Cobrado a clientes</p>
            <p class="mt-1 text-2xl font-bold">{{ money(summary.gross) }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-graphite">Para la barbería</p>
            <p class="mt-1 text-2xl font-bold text-[#7dd3fc]">{{ money(summary.monto_barberia) }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-graphite">Ya te pagaron</p>
            <p class="mt-1 text-2xl font-bold">{{ money(summary.paid) }}</p>
            <p class="text-xs text-graphite">Pendiente: {{ money(summary.pending) }}</p>
        </div>
    </section>
    <p class="mt-3 text-sm text-muted">En lo que va del año llevas <strong class="text-fg/90">{{ money(year.monto_barbero) }}</strong> en {{ year.cuts }} cortes.</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <!-- Pagos recibidos -->
        <section class="card">
            <h2 class="font-bold">Pagos recibidos</h2>
            <EstadoVacio v-if="!payouts.length" class="mt-4" title="Aún no tienes pagos registrados" />
            <ul v-else class="mt-3 divide-y divide-white/10">
                <li v-for="p in payouts" :key="p.id" class="flex items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ shortDate(p.pagado_en) }} · {{ p.method_label }}</p>
                        <p class="text-xs text-muted">{{ p.total_citas }} cortes del {{ dateOnly(p.periodo_desde) }} al {{ dateOnly(p.periodo_hasta) }}<span v-if="p.reference"> · Ref. {{ p.reference }}</span></p>
                    </div>
                    <p class="shrink-0 text-lg font-bold text-neon">{{ money(p.monto_barbero) }}</p>
                </li>
            </ul>
        </section>

        <!-- Cortes pendientes -->
        <section class="card">
            <h2 class="font-bold">Cortes por cobrar</h2>
            <EstadoVacio v-if="!pendingItems.length" class="mt-4" title="Estás al día" text="No tienes cortes pendientes por cobrar." />
            <ul v-else class="mt-3 max-h-[28rem] divide-y divide-white/10 overflow-y-auto pr-1">
                <li v-for="a in pendingItems" :key="a.id" class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ a.service }} <span class="font-normal text-muted">· {{ a.client }}</span></p>
                        <p class="text-xs text-muted">{{ shortDate(a.date) }} · {{ time(a.date) }} · cobrado {{ money(a.price) }}</p>
                    </div>
                    <p class="shrink-0 font-semibold text-warn">{{ money(a.share) }}</p>
                </li>
            </ul>
        </section>
    </div>
</template>
