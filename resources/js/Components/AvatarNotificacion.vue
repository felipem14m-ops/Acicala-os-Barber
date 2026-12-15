<script setup>
import Avatar from '@/Components/Avatar.vue';
import IconoNotificacion from '@/Components/IconoNotificacion.vue';

/**
 * Foto de quien originó la notificación con un pequeño distintivo del tipo de aviso.
 * Si la notificación no tiene remitente, muestra solo el icono del tipo.
 */
defineProps({
    actor: { type: Object, default: null },
    type: { type: String, default: 'info' },
});

const badge = {
    booked: 'bg-neon text-ink',
    cancelled: 'bg-danger text-white',
    rescheduled: 'bg-warn text-ink',
    reminder: 'bg-mint text-ink',
};
</script>

<template>
    <span class="relative inline-flex shrink-0">
        <template v-if="actor">
            <Avatar :src="actor.avatar_url" :name="actor.name" size="size-10 text-xs" rounded="rounded-2xl" class="ring-1 ring-white/15" />
            <span :class="['absolute -right-1 -bottom-1 grid size-4.5 place-items-center rounded-full ring-2 ring-[#06130b]', badge[type] ?? 'bg-white/80 text-ink']" aria-hidden="true">
                <svg class="size-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                    <path v-if="type === 'cancelled'" d="M6 6l12 12M18 6 6 18" />
                    <path v-else-if="type === 'rescheduled'" d="M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5" />
                    <path v-else-if="type === 'reminder'" d="M12 7v5l3 2" />
                    <path v-else d="m5 12 5 5 9-10" />
                </svg>
            </span>
        </template>
        <IconoNotificacion v-else :type="type" />
    </span>
</template>
