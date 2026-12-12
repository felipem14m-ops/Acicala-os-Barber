<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

/** Tarjeta de barbero (Figma: Tarjeta/Barbero). */
const props = defineProps({ barber: { type: Object, required: true } });

const firstName = computed(() => props.barber.name.split(/\s+/)[0]);
const initial = computed(() => props.barber.name.trim().charAt(0).toUpperCase());
const stars = computed(() => Math.round(Number(props.barber.rating) || 0));
// Siempre 3 casillas de portafolio; las vacías se rellenan con degradado de marca.
const thumbs = computed(() => {
    const raw = props.barber.portfolio;
    const items = (Array.isArray(raw) ? raw : raw?.data ?? []).slice(0, 3);
    return [0, 1, 2].map((i) => items[i] ?? null);
});
const placeholder = ['from-[#0d5933]', 'from-[#0d7333]', 'from-[#0d8c33]'];
</script>

<template>
    <article v-spotlight v-tilt="4" class="glass-card group flex h-full flex-col gap-3.5 rounded-[32px] p-5 transition-[border-color,box-shadow] duration-500 hover:border-neon/40 hover:shadow-glow">
        <Link :href="route('barbers.show', barber.id)" prefetch class="flex flex-col gap-3.5 rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neon">
            <div class="flex items-center gap-3.5">
                <span class="grid size-[68px] shrink-0 place-items-center overflow-hidden rounded-full border-2 border-neon bg-gradient-to-br from-neon to-[#05331c] shadow-[0_0_18px_rgb(34_227_107_/_0.35)] transition duration-500 group-hover:scale-105">
                    <img v-if="barber.photo_url" :src="barber.photo_url" :alt="`Foto de ${barber.name}`" loading="lazy" class="size-full object-cover" />
                    <span v-else class="font-display text-5xl leading-none text-white/90" aria-hidden="true">{{ initial }}</span>
                </span>
                <span class="flex min-w-0 flex-col gap-0.5">
                    <span class="truncate text-lg leading-[1.35] font-semibold text-fg">{{ barber.name }}</span>
                    <span v-if="barber.rating" class="text-[13px] leading-normal text-neon/90">
                        <span aria-hidden="true">{{ '★'.repeat(stars) }}{{ '☆'.repeat(5 - stars) }}</span>
                        <span class="ml-1.5">{{ Number(barber.rating).toFixed(1) }} · {{ barber.reviews_count }} {{ barber.reviews_count === 1 ? 'reseña' : 'reseñas' }}</span>
                    </span>
                    <span v-else class="text-[13px] leading-normal text-neon/70">Nuevo en el equipo</span>
                </span>
            </div>

            <p class="line-clamp-2 min-h-[2lh] text-[15px] leading-[1.55] text-muted">{{ barber.bio || barber.specialty || "Barbero de Acicalao's Barber." }}</p>

            <div class="grid grid-cols-3 gap-2" :aria-label="`Portafolio de ${barber.name}`">
                <span v-for="(t, i) in thumbs" :key="i" class="relative h-[clamp(56px,9svh,84px)] overflow-hidden rounded-[14px] border border-white/[0.14]">
                    <img v-if="t" :src="t.url" :alt="t.caption || `Trabajo de ${barber.name}`" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-110" />
                    <span v-else :class="['block size-full bg-gradient-to-br to-[#05331c]', placeholder[i]]" aria-hidden="true" />
                </span>
            </div>
        </Link>

        <Link :href="route('booking.create', { barber: barber.id })" class="btn-green mt-auto w-full">Reservar con {{ firstName }}</Link>
    </article>
</template>
