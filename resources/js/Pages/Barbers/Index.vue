<script setup>
import { Head } from '@inertiajs/vue3';
import BarberCard from '@/Components/BarberCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SectionHeader from '@/Components/SectionHeader.vue';

defineProps({ barbers: Array });
</script>

<template>
    <Head title="Nuestros barberos" />

    <div class="flex flex-col gap-10">
        <SectionHeader tag="h1" eyebrow="El equipo" title="Nuestros barberos" lead="Mira el portafolio y las calificaciones de cada barbero antes de reservar." />

        <EmptyState v-if="!barbers.length" title="Pronto conocerás a nuestro equipo" />

        <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="(b, i) in barbers" :key="b.id" v-reveal="(i % 3) * 100">
                <BarberCard :barber="b" />
            </div>
        </div>
    </div>
</template>
