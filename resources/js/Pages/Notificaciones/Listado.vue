<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import AvatarNotificacion from '@/Components/AvatarNotificacion.vue';
import ModalPerfilUsuario from '@/Components/ModalPerfilUsuario.vue';
import { relative } from '@/Composables/formato';

const props = defineProps({ notifications: Array });
const filter = ref('all');
const viewing = ref(null);

const unreadCount = computed(() => props.notifications.filter((n) => !n.read).length);
const shown = computed(() => (filter.value === 'unread' ? props.notifications.filter((n) => !n.read) : props.notifications));

// Agrupa por día: Hoy, Ayer, o la fecha.
const groups = computed(() => {
    const key = (iso) => new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Bogota' }).format(new Date(iso));
    const today = key(new Date().toISOString());
    const yesterday = key(new Date(Date.now() - 864e5).toISOString());
    const map = new Map();
    for (const n of shown.value) {
        const k = key(n.created_at);
        const label = k === today ? 'Hoy' : k === yesterday ? 'Ayer' : new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(n.created_at));
        if (!map.has(label)) map.set(label, []);
        map.get(label).push(n);
    }
    return [...map.entries()];
});

const markAll = () =>
    router.patch(route('notifications.read-all'), {}, {
        preserveScroll: true,
        optimistic: (p) => ({ notifications: p.notifications.map((n) => ({ ...n, read: true })), unreadNotifications: 0 }),
    });

const open = (n) => {
    const go = () => n.url && router.visit(n.url);
    if (n.read) return go();
    router.patch(route('notifications.read', n.id), {}, {
        preserveScroll: true,
        optimistic: (p) => ({
            notifications: p.notifications.map((x) => (x.id === n.id ? { ...x, read: true } : x)),
            unreadNotifications: Math.max(0, p.unreadNotifications - 1),
        }),
        onSuccess: go,
    });
};

const fullDate = (iso) => new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'America/Bogota' }).format(new Date(iso));
</script>

<template>
    <Head title="Notificaciones" />
    <div class="mx-auto max-w-2xl">
        <p class="overline-label">Centro de avisos</p>
        <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
            <h1 class="page-title">Notificaciones</h1>
            <button v-if="unreadCount" class="btn-ghost !px-4 !py-2 text-sm" @click="markAll">Marcar todas como leídas</button>
        </div>

        <div class="mt-5 inline-flex rounded-full border border-white/10 bg-white/[0.04] p-1">
            <button
                v-for="f in [{ v: 'all', l: 'Todas' }, { v: 'unread', l: `Sin leer${unreadCount ? ` (${unreadCount})` : ''}` }]"
                :key="f.v"
                :class="['min-h-10 rounded-full px-4 py-2 text-sm font-medium transition sm:min-h-0 sm:py-1.5', filter === f.v ? 'bg-neon/15 text-mint ring-1 ring-neon/40' : 'text-muted hover:text-fg']"
                @click="filter = f.v"
            >{{ f.l }}</button>
        </div>

        <EstadoVacio v-if="!shown.length" class="mt-6" :title="filter === 'unread' ? 'No tienes notificaciones sin leer' : 'Sin notificaciones'" />

        <section v-for="[label, items] in groups" :key="label" class="mt-6">
            <h2 class="mb-2 text-xs font-semibold tracking-[0.2em] text-soft uppercase first-letter:uppercase">{{ label }}</h2>
            <ul class="glass-card rounded-[1.75rem] divide-y divide-white/[0.06] overflow-hidden !p-0">
                <li v-for="n in items" :key="n.id" :class="['flex gap-4 px-5 py-4 transition hover:bg-white/[0.05]', !n.read && 'bg-neon/[0.04]']">
                    <button v-if="n.actor" type="button" class="h-fit rounded-2xl transition hover:scale-105 focus-visible:ring-2 focus-visible:ring-neon" :aria-label="`Ver perfil de ${n.actor.name}`" :title="`Ver perfil de ${n.actor.name}`" @click="viewing = n">
                        <AvatarNotificacion :actor="n.actor" :type="n.type" />
                    </button>
                    <AvatarNotificacion v-else :type="n.type" />
                    <button type="button" class="flex min-w-0 flex-1 gap-4 text-left" @click="open(n)">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span :class="['font-semibold', n.read ? 'text-fg/70' : 'text-fg/95']">{{ n.title }}</span>
                                <span v-if="!n.read" class="size-2 rounded-full bg-neon shadow-[0_0_8px_#22e36b]" aria-label="Sin leer" />
                            </span>
                            <span v-if="n.actor" class="mt-0.5 block text-xs font-medium text-mint/80">{{ n.actor.name }} · {{ n.actor.role_label }}</span>
                            <span class="mt-0.5 block text-sm text-muted">{{ n.body }}</span>
                            <span class="mt-1 block text-xs text-soft" :title="fullDate(n.created_at)">{{ relative(n.created_at) }}</span>
                        </span>
                        <svg v-if="n.url" class="mt-3 size-4 shrink-0 text-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6" /></svg>
                    </button>
                </li>
            </ul>
        </section>

        <ModalPerfilUsuario :notification="viewing" @close="viewing = null" />
    </div>
</template>
