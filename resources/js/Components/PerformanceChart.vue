<script setup>
import { computed, ref } from 'vue';

/**
 * Gráfica de rendimiento (líneas con área) sin librerías.
 * data: { days: [...], months: [...], totals, previous } desde PerformanceSeries.
 * metrics: [{ key, label, color, money? }] — se pueden activar/desactivar.
 * El primer métrico activo se dibuja con área; los demás como líneas.
 */
const props = defineProps({
    data: { type: Object, required: true },
    metrics: { type: Array, required: true },
    title: { type: String, default: 'Rendimiento' },
    subtitle: { type: String, default: '' },
});

const range = ref('days');
const enabled = ref(props.metrics.filter((m) => !m.hidden).map((m) => m.key));
const active = computed(() => props.metrics.filter((m) => enabled.value.includes(m.key)));
const toggle = (k) => {
    if (enabled.value.includes(k)) {
        if (enabled.value.length > 1) enabled.value = enabled.value.filter((x) => x !== k);
    } else enabled.value = [...enabled.value, k];
};

const points = computed(() => props.data[range.value] ?? []);
const W = 720;
const H = 240;
const pad = { t: 16, r: 12, b: 28, l: 12 };

// Dinero y conteos tienen escalas distintas: cada métrico se normaliza a su propio máximo
// cuando hay mezcla; si todos son dinero, comparten escala.
const allMoney = computed(() => active.value.every((m) => m.money));
const maxOf = (key) => Math.max(1, ...points.value.map((p) => p[key] ?? 0));
const sharedMax = computed(() => Math.max(1, ...active.value.flatMap((m) => points.value.map((p) => p[m.key] ?? 0))));
const scaleMax = (m) => (allMoney.value ? sharedMax.value : maxOf(m.key));

const x = (i) => pad.l + (points.value.length <= 1 ? 0 : (i / (points.value.length - 1)) * (W - pad.l - pad.r));
const y = (v, max) => pad.t + (1 - v / max) * (H - pad.t - pad.b);

// Curva suave (monótona) que no "se pasa" por debajo de cero.
const path = (key, max) => {
    const pts = points.value.map((p, i) => [x(i), y(p[key] ?? 0, max)]);
    if (!pts.length) return '';
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 1; i < pts.length; i++) {
        const [x0, y0] = pts[i - 1];
        const [x1, y1] = pts[i];
        const cx = (x0 + x1) / 2;
        d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
    }
    return d;
};
const area = (key, max) => `${path(key, max)} L${x(points.value.length - 1)},${H - pad.b} L${x(0)},${H - pad.b} Z`;

const fmtMoney = (v) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(v ?? 0);
const short = (v) => (v >= 1e6 ? `$${(v / 1e6).toFixed(v >= 1e7 ? 0 : 1)} M` : v >= 1e3 ? `$${Math.round(v / 1e3)} mil` : `$${v}`);
const fmt = (m, v) => (m.money ? fmtMoney(v) : `${v ?? 0}`);

const hover = ref(null);
const svg = ref(null);
const onMove = (e) => {
    const rect = svg.value.getBoundingClientRect();
    const px = ((e.clientX - rect.left) / rect.width) * W;
    const n = points.value.length;
    const i = Math.round(((px - pad.l) / (W - pad.l - pad.r)) * (n - 1));
    hover.value = Math.min(n - 1, Math.max(0, i));
};

// Etiquetas del eje X sin encimarse.
const every = computed(() => Math.ceil(points.value.length / (range.value === 'days' ? 8 : 12)));

const totals = computed(() => props.data.totals?.[range.value] ?? {});
const main = computed(() => active.value[0]);
const trend = computed(() => {
    if (range.value !== 'days' || !main.value) return null;
    const prev = props.data.previous?.[main.value.key];
    if (prev === undefined || prev === null) return null;
    const now = totals.value[main.value.key] ?? 0;
    if (!prev) return now ? { up: true, text: 'Nuevo' } : null;
    const pct = Math.round(((now - prev) / prev) * 100);
    return { up: pct >= 0, text: `${pct >= 0 ? '+' : ''}${pct}% vs. 30 días anteriores` };
});
const gid = `g${Math.random().toString(36).slice(2, 8)}`;
</script>

<template>
    <section class="card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="font-bold">{{ title }}</h2>
                <p v-if="subtitle" class="text-sm text-graphite">{{ subtitle }}</p>
            </div>
            <div class="inline-flex shrink-0 rounded-full border border-white/10 bg-white/[0.04] p-1" role="tablist" aria-label="Rango">
                <button
                    v-for="r in [{ k: 'days', l: '30 días' }, { k: 'months', l: '12 meses' }]"
                    :key="r.k"
                    role="tab"
                    :aria-selected="range === r.k"
                    :class="['min-h-10 rounded-full px-3.5 py-2 text-xs font-semibold transition sm:min-h-0 sm:py-1.5', range === r.k ? 'bg-neon/15 text-mint ring-1 ring-neon/40' : 'text-muted hover:text-fg']"
                    @click="(range = r.k), (hover = null)"
                >{{ r.l }}</button>
            </div>
        </div>

        <!-- Totales del rango + leyenda (clic para mostrar/ocultar) -->
        <div class="mt-4 flex flex-wrap gap-2">
            <button
                v-for="m in metrics"
                :key="m.key"
                type="button"
                :aria-pressed="enabled.includes(m.key)"
                :class="['flex min-w-0 items-center gap-2.5 rounded-2xl border px-3 py-2 text-left transition', enabled.includes(m.key) ? 'border-white/15 bg-white/[0.05]' : 'border-white/5 opacity-45 hover:opacity-70']"
                @click="toggle(m.key)"
            >
                <span class="size-2.5 shrink-0 rounded-full" :style="{ background: m.color, boxShadow: `0 0 10px ${m.color}` }" />
                <span class="min-w-0">
                    <span class="block text-[11px] tracking-wide text-muted uppercase">{{ m.label }}</span>
                    <span class="block text-base font-bold text-fg/95">{{ fmt(m, totals[m.key]) }}</span>
                </span>
            </button>
            <span v-if="trend" :class="['self-center rounded-full px-2.5 py-1 text-xs font-semibold', trend.up ? 'bg-neon/10 text-neon' : 'bg-danger/10 text-danger']">
                {{ trend.up ? '▲' : '▼' }} {{ trend.text }}
            </span>
        </div>

        <!-- Gráfica -->
        <div class="relative mt-5">
            <svg
                ref="svg"
                :viewBox="`0 0 ${W} ${H}`"
                class="h-56 w-full touch-pan-y sm:h-64"
                preserveAspectRatio="none"
                role="img"
                :aria-label="`${title}: ${active.map((m) => `${m.label} ${fmt(m, totals[m.key])}`).join(', ')}`"
                @pointermove="onMove"
                @pointerdown="onMove"
                @pointerleave="hover = null"
            >
                <defs>
                    <linearGradient v-for="m in active" :id="`${gid}-${m.key}`" :key="m.key" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0%" :stop-color="m.color" stop-opacity="0.35" />
                        <stop offset="100%" :stop-color="m.color" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <!-- Guías -->
                <line v-for="f in [0, 0.5, 1]" :key="f" :x1="pad.l" :x2="W - pad.r" :y1="pad.t + f * (H - pad.t - pad.b)" :y2="pad.t + f * (H - pad.t - pad.b)" stroke="rgba(255,255,255,0.08)" stroke-dasharray="3 5" vector-effect="non-scaling-stroke" />
                <!-- Series -->
                <template v-for="(m, i) in active" :key="m.key">
                    <path v-if="i === 0" :d="area(m.key, scaleMax(m))" :fill="`url(#${gid}-${m.key})`" />
                    <path :d="path(m.key, scaleMax(m))" fill="none" :stroke="m.color" :stroke-width="i === 0 ? 2.5 : 2" :stroke-dasharray="m.dashed ? '6 5' : null" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                </template>
                <!-- Cursor -->
                <template v-if="hover !== null">
                    <line :x1="x(hover)" :x2="x(hover)" :y1="pad.t" :y2="H - pad.b" stroke="rgba(255,255,255,0.25)" vector-effect="non-scaling-stroke" />
                </template>
            </svg>
            <!-- Puntos del cursor (HTML para que no se deformen) -->
            <template v-if="hover !== null">
                <span
                    v-for="m in active"
                    :key="m.key"
                    class="pointer-events-none absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-ink"
                    :style="{ left: `${(x(hover) / W) * 100}%`, top: `${(y(points[hover][m.key] ?? 0, scaleMax(m)) / H) * 100}%`, background: m.color, boxShadow: `0 0 10px ${m.color}` }"
                />
                <div
                    class="pointer-events-none absolute top-0 z-10 min-w-44 rounded-2xl border border-white/10 bg-[#06130b]/95 px-3 py-2.5 text-xs shadow-xl backdrop-blur"
                    :style="x(hover) / W > 0.6 ? { right: `${100 - (x(hover) / W) * 100 + 2}%` } : { left: `${(x(hover) / W) * 100 + 2}%` }"
                >
                    <p class="mb-1 font-semibold text-fg/90">{{ points[hover].long }}</p>
                    <p v-for="m in active" :key="m.key" class="flex items-center justify-between gap-4 text-muted">
                        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full" :style="{ background: m.color }" />{{ m.label }}</span>
                        <strong class="text-fg/90">{{ fmt(m, points[hover][m.key]) }}</strong>
                    </p>
                </div>
            </template>
            <!-- Eje X -->
            <div class="relative mt-1 h-4 text-[10px] text-graphite">
                <span
                    v-for="(p, i) in points"
                    v-show="i % every === 0"
                    :key="p.key"
                    class="absolute -translate-x-1/2 whitespace-nowrap"
                    :style="{ left: `${(x(i) / W) * 100}%` }"
                >{{ p.label }}</span>
            </div>
            <p v-if="allMoney && active.length" class="mt-2 text-[11px] text-soft">Escala máxima: {{ short(sharedMax) }}</p>
        </div>
    </section>
</template>
