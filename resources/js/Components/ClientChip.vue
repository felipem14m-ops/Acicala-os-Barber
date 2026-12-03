<script setup>
import { computed } from 'vue';
import Avatar from '@/Components/Avatar.vue';

/** Foto + nombre del cliente, clicable para abrir su ficha. Muestra si es nuevo o cuántas visitas lleva. */
const props = defineProps({
    client: { type: Object, required: true },
    insight: { type: Object, default: null },
    size: { type: String, default: 'size-11 text-sm' },
});
defineEmits(['open']);

const tag = computed(() => {
    if (!props.insight) return null;
    const v = props.insight.visits;
    if (v === 0) return { text: 'Nuevo', cls: 'border-mint/40 text-mint' };
    if (v >= 8) return { text: `VIP · ${v} visitas`, cls: 'border-neon/60 bg-neon/10 text-neon' };
    return { text: `${v} ${v === 1 ? 'visita' : 'visitas'}`, cls: 'border-white/15 text-muted' };
});
</script>

<template>
    <button
        type="button"
        class="group flex min-w-0 items-center gap-3 rounded-2xl text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neon"
        :title="`Ver ficha de ${client.name}`"
        @click="$emit('open')"
    >
        <Avatar :src="client.avatar_url" :name="client.name" :size="size" class="ring-1 ring-white/15 transition group-hover:ring-neon/60" />
        <span class="min-w-0">
            <span class="flex flex-wrap items-center gap-2">
                <span class="truncate font-semibold text-fg/90 underline-offset-4 transition group-hover:text-mint group-hover:underline">{{ client.name }}</span>
                <span v-if="tag" :class="['rounded-full border px-2 py-px text-[10px] font-semibold tracking-wide uppercase', tag.cls]">{{ tag.text }}</span>
                <span v-if="insight?.no_shows" class="rounded-full border border-danger/40 px-2 py-px text-[10px] font-semibold tracking-wide text-danger uppercase">{{ insight.no_shows }} no asistió</span>
            </span>
            <slot />
        </span>
    </button>
</template>
