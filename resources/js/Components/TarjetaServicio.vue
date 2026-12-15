<script setup>
import { Link } from '@inertiajs/vue3';
import { money, minutes } from '@/Composables/formato';

/** Tarjeta de servicio (Figma: Tarjeta/Servicio). */
defineProps({ service: { type: Object, required: true }, href: { type: String, required: true } });
</script>

<template>
    <Link v-spotlight v-tilt="4" :href="href" class="glass-card group flex h-full flex-col gap-2.5 rounded-3xl p-5 transition-[border-color,box-shadow] duration-500 hover:border-neon/40 hover:shadow-glow focus-visible:outline-2 focus-visible:outline-neon">
        <span class="grid size-11 place-items-center rounded-[14px] border border-neon bg-neon/[0.12] text-neon transition duration-500 group-hover:rotate-[-8deg] group-hover:shadow-glow">
            <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="6" cy="6" r="3" /><circle cx="6" cy="18" r="3" /><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" /></svg>
        </span>
        <h3 class="text-xl leading-[1.3] font-semibold text-fg">{{ service.name }}</h3>
        <p class="line-clamp-2 flex-1 text-[15px] leading-[1.55] text-muted">{{ service.description }}</p>
        <div class="flex items-center justify-between gap-3">
            <span class="font-display text-4xl leading-none tracking-[0.01em] text-neon/90">{{ money(service.price) }}</span>
            <span class="text-[13px] text-muted">{{ minutes(service.duracion_minutos) }}</span>
        </div>
    </Link>
</template>
