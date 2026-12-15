<script setup>
/** Encabezado de sección (Figma: Label/Overline + Display/L + Body/L). */
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    lead: { type: String, default: '' },
    tag: { type: String, default: 'h2' },
});
</script>

<template>
    <header v-inview class="flex max-w-2xl flex-col gap-2.5">
        <p v-if="eyebrow" class="overline-label">{{ eyebrow }}</p>
        <component :is="tag" class="display-l"><span class="line-mask"><span><slot name="title">{{ title }}</slot></span></span></component>
        <p v-if="lead" v-reveal="160" class="body-l">{{ lead }}</p>
    </header>
</template>
