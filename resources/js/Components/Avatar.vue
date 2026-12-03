<script setup>
import { computed } from 'vue';

/** Foto del barbero o, si no tiene, sus iniciales sobre degradado esmeralda. */
const props = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
    size: { type: String, default: 'size-12 text-lg' },
    rounded: { type: String, default: 'rounded-full' },
});

const initials = computed(() =>
    props.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p.charAt(0).toUpperCase())
        .join(''),
);
</script>

<template>
    <img v-if="src" :src="src" :alt="`Foto de ${name}`" loading="lazy" :class="['shrink-0 object-cover', size, rounded]" />
    <span v-else :class="['grid shrink-0 place-items-center bg-gradient-to-br from-forest via-deep to-ink font-display tracking-wider text-neon/80', size, rounded]" aria-hidden="true">{{ initials }}</span>
</template>
