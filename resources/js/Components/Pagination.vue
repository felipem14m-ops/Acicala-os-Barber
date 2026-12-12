<script setup>
import { computed } from 'vue';

/** Controles de paginación: resumen, tamaño de página y números con saltos (…). */
const page = defineModel('page', { type: Number, required: true });
const size = defineModel('size', { type: Number, required: true });
const props = defineProps({
    pages: { type: Number, required: true },
    total: { type: Number, required: true },
    from: { type: Number, required: true },
    to: { type: Number, required: true },
    sizes: { type: Array, default: () => [10, 25, 50] },
    label: { type: String, default: 'registros' },
});

const numbers = computed(() => {
    const n = props.pages;
    const p = page.value;
    if (n <= 7) return Array.from({ length: n }, (_, i) => i + 1);
    const set = new Set([1, n, p - 1, p, p + 1].filter((x) => x >= 1 && x <= n));
    const list = [...set].sort((a, b) => a - b);
    return list.flatMap((x, i) => (i && x - list[i - 1] > 1 ? ['…', x] : [x]));
});
</script>

<template>
    <nav class="mt-4 flex flex-col items-center justify-between gap-3 text-sm sm:flex-row" aria-label="Paginación">
        <div class="flex items-center gap-3 text-graphite">
            <span>{{ from }}–{{ to }} de {{ total }} {{ label }}</span>
            <select v-model.number="size" class="input min-h-9 w-auto py-1" aria-label="Elementos por página">
                <option v-for="s in sizes" :key="s" :value="s">{{ s }} / pág.</option>
            </select>
        </div>
        <div v-if="pages > 1" class="flex items-center gap-1">
            <button type="button" class="grid size-10 place-items-center rounded-full border border-white/10 transition hover:border-neon disabled:opacity-40" :disabled="page === 1" aria-label="Página anterior" @click="page--">‹</button>
            <template v-for="(n, i) in numbers" :key="i">
                <span v-if="n === '…'" class="px-1 text-graphite">…</span>
                <button
                    v-else
                    type="button"
                    :aria-current="n === page ? 'page' : undefined"
                    :class="['grid size-10 place-items-center rounded-full border font-semibold transition', n === page ? 'border-neon bg-neon/15 text-neon' : 'border-white/10 hover:border-white/30']"
                    @click="page = n"
                >
                    {{ n }}
                </button>
            </template>
            <button type="button" class="grid size-10 place-items-center rounded-full border border-white/10 transition hover:border-neon disabled:opacity-40" :disabled="page === pages" aria-label="Página siguiente" @click="page++">›</button>
        </div>
    </nav>
</template>
