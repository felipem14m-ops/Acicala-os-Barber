<script setup>
/** Icono por tipo de notificación (agendada, cancelada, reprogramada, recordatorio). */
defineProps({ type: { type: String, default: 'info' } });

const tone = {
    booked: 'bg-neon/15 text-neon ring-neon/30',
    cancelled: 'bg-danger/15 text-danger ring-danger/30',
    rescheduled: 'bg-warn/15 text-warn ring-warn/30',
    reminder: 'bg-mint/10 text-mint ring-mint/25',
    info: 'bg-white/[0.06] text-muted ring-white/10',
};
</script>

<template>
    <span :class="['grid size-10 shrink-0 place-items-center rounded-2xl ring-1', tone[type] ?? tone.info]" aria-hidden="true">
        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <template v-if="type === 'booked'"><rect x="3" y="4" width="18" height="17" rx="3" /><path d="M8 2v4M16 2v4M3 10h18M9 15l2 2 4-4" /></template>
            <template v-else-if="type === 'cancelled'"><rect x="3" y="4" width="18" height="17" rx="3" /><path d="M8 2v4M16 2v4M3 10h18M10 14l4 4M14 14l-4 4" /></template>
            <template v-else-if="type === 'rescheduled'"><path d="M21 12a9 9 0 1 1-3-6.7L21 8" /><path d="M21 3v5h-5M12 7v5l3 2" /></template>
            <template v-else-if="type === 'reminder'"><circle cx="12" cy="13" r="8" /><path d="M12 9v4l2 2M5 3 2 6M22 6l-3-3" /></template>
            <template v-else><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></template>
        </svg>
    </span>
</template>
