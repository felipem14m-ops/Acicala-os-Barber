<script setup>
import logo from '../../images/brand/logo.webp';

/** Separador entre secciones: dos líneas neón que se dibujan al bajar y el logo al centro. */
defineProps({ label: { type: String, default: '' } });
</script>

<template>
    <div v-inview class="divider mx-auto max-w-7xl px-5 sm:px-8" role="separator" :aria-label="label || undefined">
        <span class="divider-line" />
        <span class="divider-badge glass flex items-center gap-3 rounded-full py-1.5 pr-4 pl-1.5">
            <img :src="logo" alt="" class="size-8 object-contain" />
            <span v-if="label" class="text-[11px] font-medium tracking-[0.3em] text-muted uppercase">{{ label }}</span>
        </span>
        <span class="divider-line" />
    </div>
</template>
