<script setup>
defineProps({ title: String, text: String });
</script>

<template>
    <div class="glass rounded-3xl border-dashed px-6 py-12 text-center">
        <span class="mx-auto grid size-12 place-items-center rounded-2xl border border-neon/30 bg-neon/10 text-neon">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="6" cy="6" r="3" /><circle cx="6" cy="18" r="3" /><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" /></svg>
        </span>
        <p class="mt-4 font-semibold">{{ title }}</p>
        <p v-if="text" class="mt-1 text-sm text-muted">{{ text }}</p>
        <div class="mt-4 empty:hidden"><slot /></div>
    </div>
</template>
