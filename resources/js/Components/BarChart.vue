<script setup>
import { computed, ref } from 'vue';

/**
 * Barras verticales de una sola serie (un solo color = magnitud), con detalle al pasar
 * el cursor o tocar. Sin librerías: liviano y con el estilo de la app.
 * points: [{ label, value, detail? }]
 */
const props = defineProps({
    points: { type: Array, required: true },
    format: { type: Function, default: (v) => v },
    color: { type: String, default: 'bg-barber' },
    height: { type: String, default: 'h-56' },
    ariaLabel: { type: String, default: 'Gráfico de barras' },
});

const max = computed(() => Math.max(1, ...props.points.map((p) => p.value)));
const ticks = computed(() => [1, 0.5, 0].map((f) => ({ f, label: props.format(Math.round(max.value * f)) })));
const active = ref(null);
// Con muchas barras, se muestran solo algunas etiquetas del eje X para que no se encimen.
const every = computed(() => Math.ceil(props.points.length / 12));
</script>

<template>
    <div class="relative">
        <div class="flex gap-2">
            <!-- Eje Y (recesivo) -->
            <div :class="['flex w-16 shrink-0 flex-col justify-between text-right text-[10px] text-graphite', height]">
                <span v-for="t in ticks" :key="t.f" class="-translate-y-1/2 first:translate-y-0 last:translate-y-0">{{ t.label }}</span>
            </div>
            <div class="relative min-w-0 flex-1">
                <!-- Guías -->
                <div :class="['pointer-events-none absolute inset-x-0 top-0 flex flex-col justify-between', height]">
                    <div v-for="t in ticks" :key="t.f" class="border-t border-white/10" />
                </div>
                <div :class="['relative flex items-end gap-0.5', height]" role="img" :aria-label="ariaLabel" @mouseleave="active = null">
                    <button
                        v-for="(p, i) in points"
                        :key="i"
                        type="button"
                        class="group relative flex h-full min-w-0 flex-1 items-end justify-center focus-visible:outline-none"
                        :aria-label="`${p.label}: ${format(p.value)}`"
                        @mouseenter="active = i"
                        @focus="active = i"
                        @click="active = i"
                    >
                        <span
                            :class="['w-full max-w-10 rounded-t transition-all duration-300', p.value ? color : 'bg-white/10', active === i ? 'opacity-100' : active !== null ? 'opacity-50' : '']"
                            :style="{ height: p.value ? `${Math.max(2, (p.value / max) * 100)}%` : '2px' }"
                        />
                    </button>
                </div>
                <!-- Eje X -->
                <div class="mt-1 flex gap-0.5">
                    <span v-for="(p, i) in points" :key="i" class="relative h-4 min-w-0 flex-1 text-[10px] text-graphite">
                        <span v-if="i % every === 0" class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">{{ p.label }}</span>
                    </span>
                </div>
                <!-- Detalle -->
                <Transition name="fade">
                    <div
                        v-if="active !== null"
                        class="pointer-events-none absolute -top-2 z-10 -translate-x-1/2 -translate-y-full rounded-2xl bg-white/[0.07] backdrop-blur-xl ring-1 ring-white/10 px-3 py-2 text-xs whitespace-nowrap text-white shadow-lg"
                        :style="{ left: `${((active + 0.5) / points.length) * 100}%` }"
                    >
                        <p class="font-semibold">{{ points[active].label }}</p>
                        <p>{{ format(points[active].value) }}</p>
                        <p v-if="points[active].detail" class="text-white/70">{{ points[active].detail }}</p>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>
