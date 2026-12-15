<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AvatarNotificacion from '@/Components/AvatarNotificacion.vue';
import ModalPerfilUsuario from '@/Components/ModalPerfilUsuario.vue';
import Cargando from '@/Components/Cargando.vue';
import { relative } from '@/Composables/formato';

/**
 * Campana del menú: contador de no leídas + panel desplegable con las últimas
 * notificaciones. Consulta el servidor cada 45 s mientras la pestaña está visible.
 */
const page = usePage();
const open = ref(false);
const loading = ref(false);
const items = ref([]);
const loaded = ref(false);
const root = ref(null);
const unread = computed(() => page.props.unreadNotifications ?? 0);

const csrf = () => decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const api = async (url, method = 'GET') => {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': csrf() },
    });
    if (!res.ok) throw new Error(res.status);
    return res.headers.get('content-type')?.includes('json') ? res.json() : null;
};

const setUnread = (n) => (page.props.unreadNotifications = n);

const load = async () => {
    loading.value = !loaded.value;
    try {
        const data = await api(route('notifications.recent'));
        items.value = data.items;
        setUnread(data.unread);
        loaded.value = true;
    } catch {
        /* sin conexión: se mantiene lo último */
    } finally {
        loading.value = false;
    }
};

const toggle = () => {
    open.value = !open.value;
    if (open.value) load();
};

const markAll = async () => {
    items.value = items.value.map((n) => ({ ...n, read: true }));
    setUnread(0);
    try {
        await api(route('notifications.read-all'), 'PATCH');
    } catch {
        load();
    }
};

const openItem = async (n) => {
    if (!n.read) {
        n.read = true;
        setUnread(Math.max(0, unread.value - 1));
        api(route('notifications.read', n.id), 'PATCH').catch(() => {});
    }
    open.value = false;
    if (n.url) router.visit(n.url);
};

// Perfil de quien originó la notificación.
const viewing = ref(null);
const viewProfile = (n) => {
    open.value = false;
    viewing.value = n;
};

// Cerrar al hacer clic fuera o con Escape.
const onDoc = (e) => open.value && root.value && !root.value.contains(e.target) && (open.value = false);
const onKey = (e) => e.key === 'Escape' && (open.value = false);

// Sondeo liviano del contador; si llega una nueva y el panel está abierto, se refresca.
let timer = 0;
const poll = async () => {
    if (document.hidden) return;
    try {
        const data = await api(route('notifications.recent'));
        if (data.unread !== unread.value || open.value) items.value = data.items;
        setUnread(data.unread);
        loaded.value = true;
    } catch {
        /* ignorar */
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', onDoc);
    document.addEventListener('keydown', onKey);
    document.addEventListener('visibilitychange', poll);
    timer = window.setInterval(poll, 45000);
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDoc);
    document.removeEventListener('keydown', onKey);
    document.removeEventListener('visibilitychange', poll);
    clearInterval(timer);
});
router.on('navigate', () => (open.value = false));

// Animación de "timbre" cuando sube el contador.
const ring = ref(false);
watch(unread, (now, before) => {
    if (now > before) {
        ring.value = true;
        setTimeout(() => (ring.value = false), 900);
    }
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            :class="['relative grid size-10 place-items-center rounded-full transition', open ? 'bg-neon/12 text-mint ring-1 ring-neon/40' : 'text-muted hover:bg-white/[0.08] hover:text-fg']"
            :aria-expanded="open"
            aria-haspopup="true"
            :aria-label="unread ? `Notificaciones, ${unread} sin leer` : 'Notificaciones'"
            @click="toggle"
        >
            <svg :class="['size-5 origin-top', ring && 'animate-bell']" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></svg>
            <Transition name="fade">
                <span v-if="unread" class="absolute top-0.5 right-0.5 grid h-5 min-w-5 animate-pulse-glow place-items-center rounded-full bg-neon px-1 text-[10px] font-bold text-ink">
                    {{ unread > 9 ? '9+' : unread }}
                </span>
            </Transition>
        </button>

        <Transition name="drop">
            <div
                v-if="open"
                class="fixed inset-x-3 top-[calc(4.6rem+env(safe-area-inset-top,0px))] z-[60] overflow-hidden rounded-3xl border border-white/12 bg-[#06130b]/[0.97] backdrop-blur-2xl shadow-[0_24px_60px_-20px_rgba(0,0,0,0.8)] sm:absolute sm:inset-x-auto sm:top-[calc(100%+0.75rem)] sm:right-0 sm:w-[24rem]"
                role="dialog"
                aria-label="Notificaciones recientes"
            >
                <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <div>
                        <p class="font-display text-xl tracking-wide text-fg/90 uppercase">Notificaciones</p>
                        <p class="text-xs text-muted">{{ unread ? `${unread} sin leer` : 'Estás al día' }}</p>
                    </div>
                    <button v-if="unread" class="tap shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold text-mint/90 ring-1 ring-neon/30 transition hover:bg-neon/10" @click="markAll">
                        Marcar todas como leídas
                    </button>
                </div>

                <div class="max-h-[60dvh] overflow-y-auto overscroll-contain sm:max-h-[26rem]">
                    <div v-if="loading" class="grid place-items-center py-10"><Cargando class="size-5 text-neon" /></div>
                    <div v-else-if="!items.length" class="px-6 py-10 text-center">
                        <span class="mx-auto mb-3 grid size-12 place-items-center rounded-2xl bg-white/[0.05] text-muted ring-1 ring-white/10">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></svg>
                        </span>
                        <p class="font-medium text-fg/80">Sin notificaciones</p>
                        <p class="mt-1 text-sm text-muted">Aquí verás las citas agendadas, canceladas y reprogramadas.</p>
                    </div>
                    <ul v-else class="divide-y divide-white/[0.06]">
                        <li v-for="n in items" :key="n.id" :class="['flex gap-3 px-5 py-3.5 transition hover:bg-white/[0.05]', !n.read && 'bg-neon/[0.04]']">
                            <button
                                v-if="n.actor"
                                type="button"
                                class="h-fit rounded-2xl transition hover:scale-105 focus-visible:ring-2 focus-visible:ring-neon"
                                :aria-label="`Ver perfil de ${n.actor.name}`"
                                :title="`Ver perfil de ${n.actor.name}`"
                                @click="viewProfile(n)"
                            >
                                <AvatarNotificacion :actor="n.actor" :type="n.type" />
                            </button>
                            <AvatarNotificacion v-else :type="n.type" />
                            <button type="button" class="group min-w-0 flex-1 text-left" @click="openItem(n)">
                                <span class="flex items-center gap-2">
                                    <span :class="['truncate text-sm font-semibold', n.read ? 'text-fg/70' : 'text-fg/95']">{{ n.title }}</span>
                                    <span v-if="!n.read" class="size-2 shrink-0 rounded-full bg-neon shadow-[0_0_8px_#22e36b]" aria-label="Sin leer" />
                                </span>
                                <span v-if="n.actor" class="mt-0.5 block truncate text-xs font-medium text-mint/80">{{ n.actor.name }} · {{ n.actor.role_label }}</span>
                                <span :class="['mt-0.5 line-clamp-2 block text-[13px] leading-snug', n.read ? 'text-muted/80' : 'text-muted']">{{ n.body }}</span>
                                <span class="mt-1 block text-[11px] tracking-wide text-soft uppercase">{{ relative(n.created_at) }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <Link :href="route('notifications.index')" class="block border-t border-white/10 px-5 py-3 text-center text-sm font-semibold text-mint/90 transition hover:bg-white/[0.05]">
                    Ver todas las notificaciones
                </Link>
            </div>
        </Transition>

        <ModalPerfilUsuario :notification="viewing" @close="viewing = null" />
    </div>
</template>
