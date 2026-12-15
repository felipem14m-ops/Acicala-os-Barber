<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import VisorImagen from '@/Components/VisorImagen.vue';
import DivisorSeccion from '@/Components/DivisorSeccion.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import { money, minutes, shortDate } from '@/Composables/formato';

const props = defineProps({ barber: Object, services: Array, reviews: Array });

const page = usePage();
const user = computed(() => page.props.auth.user);
const canBook = computed(() => !user.value || user.value.role === 'client');
const bookHref = computed(() => route('booking.create', { barber: props.barber.id }));

const photo = ref(null);
</script>

<template>
    <Head :title="barber.name" />

    <Link :href="route('barbers.index')" class="btn-ghost -ml-3 px-4 py-2.5">← Todos los barberos</Link>

    <section v-reveal class="glass-strong mt-4 overflow-hidden rounded-[2rem]">
        <div class="grid gap-0 md:grid-cols-[280px_1fr]">
            <Avatar :src="barber.photo_url" :name="barber.name" size="aspect-square w-full md:h-full text-7xl" rounded="rounded-none" />
            <div class="flex flex-col justify-center gap-4 p-6 sm:p-10">
                <div>
                    <p v-if="barber.specialty" class="eyebrow">{{ barber.specialty }}</p>
                    <h1 class="display mt-3 text-6xl sm:text-7xl">{{ barber.name }}</h1>
                </div>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
                    <CalificacionEstrellas v-if="barber.rating" :value="barber.rating" :count="barber.reviews_count" />
                    <span v-if="barber.anios_experiencia">{{ barber.anios_experiencia }} años de experiencia</span>
                    <a v-if="barber.instagram" :href="`https://instagram.com/${barber.instagram}`" target="_blank" rel="noopener noreferrer" class="underline-offset-4 hover:underline">@{{ barber.instagram }}</a>
                </div>
                <p v-if="barber.bio" class="lead max-w-xl">{{ barber.bio }}</p>
                <Link
                    v-if="canBook"
                    :href="bookHref"
                    class="btn-primary w-fit"
                >
                    Reservar con {{ barber.name.split(' ')[0] }}
                </Link>
            </div>
        </div>
    </section>

    <DivisorSeccion label="Portafolio" class="mt-16 !px-0" />

    <!-- Portafolio -->
    <section class="mt-12">
        <div class="flex items-end justify-between">
            <h2 class="display text-5xl">Portafolio</h2>
            <span v-if="barber.portfolio.length" class="text-sm text-graphite">{{ barber.portfolio.length }} fotos</span>
        </div>
        <EstadoVacio v-if="!barber.portfolio.length" class="mt-4" title="Todavía no hay fotos" text="Este barbero pronto subirá sus cortes." />
        <div v-else class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <button
                v-for="(item, i) in barber.portfolio"
                :key="item.id"
                type="button"
                class="group relative aspect-square overflow-hidden rounded-2xl bg-cream-dark focus-visible:ring-2 focus-visible:ring-steel focus-visible:outline-none"
                :aria-label="item.caption || `Ver foto ${i + 1}`"
                @click="photo = i"
            >
                <img :src="item.url" :alt="item.caption || 'Corte'" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-110" />
                <span v-if="item.caption" class="absolute inset-x-0 bottom-0 translate-y-full bg-charcoal/80 p-2 text-left text-xs text-white transition group-hover:translate-y-0">{{ item.caption }}</span>
            </button>
        </div>
    </section>

    <DivisorSeccion label="Servicios y reseñas" class="mt-16 !px-0" />

    <div class="mt-12 grid gap-8 lg:grid-cols-2">
        <!-- Servicios -->
        <section>
            <h2 class="display text-5xl">Servicios</h2>
            <ul class="mt-4 divide-y divide-white/10 rounded-2xl bg-white/[0.06] ring-1 ring-white/10">
                <li v-for="s in services" :key="s.id" class="flex items-center justify-between gap-4 px-5 py-3.5">
                    <div>
                        <p class="font-medium">{{ s.name }}</p>
                        <p class="text-xs text-graphite">{{ minutes(s.duracion_minutos) }}</p>
                    </div>
                    <span class="font-bold text-barber">{{ money(s.price) }}</span>
                </li>
            </ul>
        </section>

        <!-- Reseñas -->
        <section>
            <h2 class="display text-5xl">Lo que dicen los clientes</h2>
            <EstadoVacio v-if="!reviews.length" class="mt-4" title="Aún no tiene reseñas" text="Las reseñas llegan de clientes que ya fueron atendidos." />
            <div v-else class="mt-4 space-y-3">
                <article v-for="r in reviews" :key="r.id" class="card">
                    <div class="flex items-center justify-between gap-3">
                        <CalificacionEstrellas :value="r.rating" />
                        <span class="text-xs text-graphite">{{ shortDate(r.created_at) }}</span>
                    </div>
                    <p v-if="r.comment" class="mt-2 text-fg">“{{ r.comment }}”</p>
                    <p class="mt-3 flex items-center gap-2 text-xs text-graphite">
                        <Avatar :src="r.author_avatar" :name="r.author" size="size-7 text-[10px]" />
                        <span><span class="font-medium text-fg/80">{{ r.author }}</span><span v-if="r.service"> · {{ r.service }}</span></span>
                    </p>
                </article>
            </div>
        </section>
    </div>

    <VisorImagen v-model:index="photo" :items="barber.portfolio" />
</template>
