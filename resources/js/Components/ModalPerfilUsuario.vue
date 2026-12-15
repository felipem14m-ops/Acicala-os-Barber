<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import Cargando from '@/Components/Cargando.vue';
import { shortDate, whatsappUrl } from '@/Composables/formato';

/**
 * Perfil del usuario que originó una notificación. Recibe la notificación (con su
 * resumen `actor`) y pide el detalle al servidor, que solo lo entrega si la
 * notificación es del usuario actual.
 */
const props = defineProps({ notification: { type: Object, default: null } });
const emit = defineEmits(['close']);

const profile = ref(null);
const loading = ref(false);
const failed = ref(false);

watch(
    () => props.notification?.id,
    async (id) => {
        profile.value = null;
        failed.value = false;
        if (!id) return;
        loading.value = true;
        try {
            const res = await fetch(route('notifications.actor', id), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) throw new Error(res.status);
            profile.value = (await res.json()).data;
        } catch {
            failed.value = true;
        } finally {
            loading.value = false;
        }
    },
);

// Mientras carga, muestra lo que ya trae la notificación.
const p = computed(() => profile.value ?? props.notification?.actor ?? null);
const since = computed(() =>
    profile.value?.member_since ? new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(new Date(`${profile.value.member_since}T12:00:00`)) : null,
);
const wa = computed(() => (profile.value?.phone ? whatsappUrl(profile.value.phone, `Hola ${profile.value.name.split(' ')[0]}, te escribo de Acicalao's Barber.`) : null));
const roleStyle = { admin: 'bg-neon/15 text-mint', barber: 'bg-steel-light text-mint', client: 'bg-cream-dark text-fg' };
</script>

<template>
    <Modal :show="!!notification" title="Perfil" @close="emit('close')">
        <div v-if="p" class="space-y-5">
            <div class="flex items-center gap-4">
                <Avatar :src="p.avatar_url" :name="p.name" size="size-20 text-2xl" rounded="rounded-3xl" class="ring-2 ring-neon/40 ring-offset-4 ring-offset-deep" />
                <div class="min-w-0">
                    <p class="truncate text-xl font-semibold text-fg/95">{{ p.name }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span :class="['rounded-full px-2.5 py-0.5 text-xs font-semibold', roleStyle[p.role]]">{{ p.role_label }}</span>
                        <span v-if="profile && !profile.activo" class="rounded-full bg-danger/15 px-2.5 py-0.5 text-xs font-semibold text-danger">Inactivo</span>
                    </div>
                    <p v-if="since" class="mt-1 text-xs text-graphite first-letter:uppercase">Miembro desde {{ since }}</p>
                </div>
            </div>

            <!-- Notificación que originó la consulta -->
            <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4">
                <p class="text-xs font-semibold tracking-wide text-soft uppercase">Notificación</p>
                <p class="mt-1 font-semibold">{{ notification.title }}</p>
                <p class="mt-0.5 text-sm text-muted">{{ notification.body }}</p>
            </div>

            <div v-if="loading" class="grid place-items-center py-4"><Cargando class="size-5 text-neon" /></div>
            <p v-else-if="failed" class="text-sm text-danger">No se pudo cargar el perfil completo.</p>

            <template v-else-if="profile">
                <dl class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-2xl bg-white/[0.05] p-3">
                        <dt class="text-xs text-graphite">Citas juntos</dt>
                        <dd class="mt-1 text-xl font-bold">{{ profile.shared.total }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/[0.05] p-3">
                        <dt class="text-xs text-graphite">Atendidas</dt>
                        <dd class="mt-1 text-xl font-bold text-neon">{{ profile.shared.completed }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/[0.05] p-3">
                        <dt class="text-xs text-graphite">Última</dt>
                        <dd class="mt-1 text-sm font-semibold first-letter:uppercase">{{ profile.shared.last_at ? shortDate(profile.shared.last_at) : '—' }}</dd>
                    </div>
                </dl>

                <div v-if="profile.barber" class="space-y-1 text-sm">
                    <p v-if="profile.barber.specialty"><span class="text-graphite">Especialidad:</span> {{ profile.barber.specialty }}</p>
                    <p v-if="profile.barber.anios_experiencia"><span class="text-graphite">Experiencia:</span> {{ profile.barber.anios_experiencia }} años</p>
                    <p v-if="profile.barber.bio" class="text-muted">{{ profile.barber.bio }}</p>
                </div>

                <ul v-if="profile.email || profile.phone" class="space-y-1 text-sm">
                    <li v-if="profile.email"><span class="text-graphite">Correo:</span> {{ profile.email }}</li>
                    <li v-if="profile.phone"><span class="text-graphite">Celular:</span> {{ profile.phone }}</li>
                </ul>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <a v-if="wa" :href="wa" target="_blank" rel="noopener" class="btn-green gap-2" :aria-label="`Escribir a ${profile.name} por WhatsApp`">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1l-.9 1.2c-.2.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 1.9.8 2.6.9 3.6.7.6-.1 1.8-.7 2-1.4.3-.7.3-1.3.2-1.4l-.8-.5ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Z" /></svg>
                        WhatsApp
                    </a>
                    <Link v-if="profile.barber" :href="profile.barber.profile_url" class="btn-primary" @click="emit('close')">Ver perfil público</Link>
                </div>
            </template>
        </div>
    </Modal>
</template>
