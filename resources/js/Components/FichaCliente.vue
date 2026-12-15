<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import Avatar from '@/Components/Avatar.vue';
import InsigniaEstado from '@/Components/InsigniaEstado.vue';
import CalificacionEstrellas from '@/Components/CalificacionEstrellas.vue';
import { money, shortDate, time, whatsappUrl } from '@/Composables/formato';

/**
 * Ficha del cliente para el barbero: contacto, fidelidad, preferencias e historial
 * de citas con ese barbero. `appointment` es la cita desde la que se abrió (opcional).
 */
const props = defineProps({
    client: { type: Object, default: null },
    appointment: { type: Object, default: null },
});
const emit = defineEmits(['close']);

const c = computed(() => props.client);
const firstName = computed(() => c.value?.name?.split(' ')[0] ?? '');

// Nivel de fidelidad según visitas atendidas con este barbero.
const tier = computed(() => {
    const v = c.value?.visits ?? 0;
    if (v === 0) return { label: 'Cliente nuevo', cls: 'border-mint/40 text-mint' };
    if (v < 3) return { label: 'Ocasional', cls: 'border-white/20 text-fg/80' };
    if (v < 8) return { label: 'Frecuente', cls: 'border-neon/50 text-neon' };
    return { label: 'Cliente VIP', cls: 'border-neon bg-neon/15 text-neon shadow-[0_0_14px_rgba(34,227,107,0.35)]' };
});

// Asistencia: atendidas / (atendidas + no asistió).
const attendance = computed(() => {
    const done = c.value?.visits ?? 0;
    const total = done + (c.value?.no_shows ?? 0);
    return total ? Math.round((done / total) * 100) : null;
});

const since = computed(() =>
    c.value?.member_since ? new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(new Date(`${c.value.member_since}T12:00:00`)) : null,
);

const wa = computed(() => {
    if (!c.value?.phone) return null;
    const when = props.appointment ? ` para tu cita del ${shortDate(props.appointment.inicia_en)} a las ${time(props.appointment.inicia_en)}` : '';
    return whatsappUrl(c.value.phone, `Hola ${firstName.value}, te escribo de Acicalao's Barber${when}.`);
});
</script>

<template>
    <Modal :show="!!client" title="Ficha del cliente" max-width="max-w-2xl" @close="emit('close')">
        <template v-if="c">
            <!-- Encabezado -->
            <div class="flex flex-wrap items-center gap-4">
                <div class="relative">
                    <Avatar :src="c.avatar_url" :name="c.name" size="size-20 text-2xl" rounded="rounded-3xl" class="ring-2 ring-neon/40 ring-offset-4 ring-offset-deep" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xl font-semibold text-fg/95">{{ c.name }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span :class="['rounded-full border px-2.5 py-0.5 text-xs font-semibold', tier.cls]">{{ tier.label }}</span>
                        <span v-if="since" class="text-xs text-muted">Cliente desde {{ since }}</span>
                    </div>
                </div>
            </div>

            <!-- Contacto -->
            <div class="mt-5 flex flex-wrap gap-2">
                <a v-if="c.phone" :href="`tel:${c.phone}`" class="btn-glass !px-4 !py-2 text-sm">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z" /></svg>
                    {{ c.phone }}
                </a>
                <a v-if="wa" :href="wa" target="_blank" rel="noopener" class="btn-green !px-4 !py-2 text-sm">
                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1l-.9 1.2c-.2.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 1.9.8 2.6.9 3.6.7.6-.1 1.8-.7 2-1.4.3-.7.3-1.3.2-1.4l-.8-.5ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Z" /></svg>
                    WhatsApp
                </a>
                <a v-if="c.email" :href="`mailto:${c.email}`" class="btn-ghost !px-4 !py-2 text-sm">{{ c.email }}</a>
            </div>

            <!-- Métricas -->
            <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-3">
                    <dt class="text-[11px] tracking-wider text-muted uppercase">Visitas</dt>
                    <dd class="mt-1 text-2xl font-bold text-fg/95">{{ c.visits }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-3">
                    <dt class="text-[11px] tracking-wider text-muted uppercase">Gastado</dt>
                    <dd class="mt-1 text-lg font-bold text-neon/90">{{ money(c.total_spent) }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-3">
                    <dt class="text-[11px] tracking-wider text-muted uppercase">Asistencia</dt>
                    <dd :class="['mt-1 text-2xl font-bold', attendance === null ? 'text-muted' : attendance >= 80 ? 'text-fg/95' : 'text-warn']">{{ attendance === null ? '—' : `${attendance}%` }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-3">
                    <dt class="text-[11px] tracking-wider text-muted uppercase">No asistió</dt>
                    <dd :class="['mt-1 text-2xl font-bold', c.no_shows ? 'text-danger' : 'text-fg/95']">{{ c.no_shows }}</dd>
                </div>
            </dl>

            <!-- Preferencias -->
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                    <p class="overline-label">Servicio favorito</p>
                    <p class="mt-1 font-medium text-fg/90">{{ c.favorite_service ?? 'Aún sin historial' }}</p>
                    <p v-if="c.last_visit" class="mt-2 text-sm text-muted">
                        Última visita: <span class="text-fg/80">{{ shortDate(c.last_visit.date) }}</span> · {{ c.last_visit.service }}
                    </p>
                    <p v-if="c.cancellations" class="mt-1 text-sm text-muted">{{ c.cancellations }} {{ c.cancellations === 1 ? 'cancelación' : 'cancelaciones' }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                    <p class="overline-label">Su opinión</p>
                    <template v-if="c.last_review">
                        <div class="mt-1 flex items-center gap-2">
                            <CalificacionEstrellas :value="c.avg_rating" />
                        </div>
                        <p v-if="c.last_review.comment" class="mt-2 line-clamp-3 text-sm text-fg/75 italic">“{{ c.last_review.comment }}”</p>
                    </template>
                    <p v-else class="mt-1 text-sm text-muted">Todavía no ha calificado.</p>
                </div>
            </div>

            <!-- Nota de la cita actual -->
            <div v-if="appointment?.notes" class="mt-4 rounded-2xl border border-neon/25 bg-neon/[0.06] p-4">
                <p class="overline-label !text-mint/80">Nota para esta cita</p>
                <p class="mt-1 text-fg/85">“{{ appointment.notes }}”</p>
            </div>

            <!-- Historial -->
            <div class="mt-6">
                <p class="overline-label">Historial contigo</p>
                <p v-if="!c.history.length" class="mt-2 text-sm text-muted">Es su primera cita contigo.</p>
                <ol v-else class="relative mt-3 space-y-3 border-l border-white/10 pl-5">
                    <li v-for="h in c.history" :key="h.id" class="relative">
                        <span :class="['absolute top-1.5 -left-[25px] size-2.5 rounded-full ring-4 ring-deep', h.status === 'completed' ? 'bg-neon' : h.status === 'no_show' ? 'bg-danger' : h.status === 'cancelled' ? 'bg-white/30' : 'bg-mint/70']" />
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="text-sm font-medium text-fg/90">{{ shortDate(h.date) }} · {{ time(h.date) }}</span>
                            <InsigniaEstado :status="h.status" :label="h.status_label" />
                        </div>
                        <p class="text-sm text-muted">{{ h.service }} · {{ money(h.price) }}</p>
                        <p v-if="h.notes" class="mt-0.5 text-sm text-fg/60 italic">“{{ h.notes }}”</p>
                    </li>
                </ol>
            </div>
        </template>
    </Modal>
</template>
