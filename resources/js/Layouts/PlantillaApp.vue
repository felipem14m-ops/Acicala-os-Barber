<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import PilaAvisos from '@/Components/PilaAvisos.vue';
import CampanaNotificaciones from '@/Components/CampanaNotificaciones.vue';
import Avatar from '@/Components/Avatar.vue';
import { useAvisos } from '@/Composables/useAvisos';
import { useScroll } from '@/Composables/movimiento';
import logo from '../../images/brand/logo.webp';

const page = usePage();
const toast = useAvisos();
const user = computed(() => page.props.auth.user);
const menuOpen = ref(false);
const { progress, scrolled } = useScroll();
const onHome = computed(() => page.component === 'Home');

// Páginas a pantalla completa (sin contenedor): la portada y el acceso.
const fullBleed = computed(() => ['Home', 'Auth/Login', 'Auth/Register'].includes(page.component));

// Mensajes flash del servidor (Inertia::flash) -> toast. Llegan una sola vez por respuesta.
const showFlash = (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
};
showFlash(page.flash);
router.on('flash', (event) => showFlash(event.detail.flash));

router.on('navigate', () => (menuOpen.value = false));
router.on('httpException', (event) => {
    if (event.detail.response.status === 403) {
        event.preventDefault();
        toast.error('No tienes permiso para hacer eso.');
    }
});

// Portada: todos (con o sin sesión) ven las secciones del portal público.
const publicLinks = () => {
    const home = route('home');
    return [
        { label: 'Inicio', route: 'home', section: 'inicio', url: `${home}#inicio` },
        { label: 'Servicios', route: 'home', section: 'servicios', url: `${home}#servicios` },
        { label: 'Barberos', route: 'barbers.*', href: 'barbers.index', section: 'barberos', url: onHome.value ? `${home}#barberos` : null },
        { label: 'Productos', route: 'home', section: 'productos', url: `${home}#productos` },
        { label: 'Galería', route: 'home', section: 'galeria', url: `${home}#galeria` },
    ];
};

// Panel principal de cada rol (botón "Mi panel" en la portada).
const panelRoute = computed(() => ({ admin: 'admin.dashboard', barber: 'barber.dashboard', client: 'appointments.index' })[user.value?.role] ?? null);

// "Mi perfil": el barbero edita su perfil público; clientes y admin su cuenta (foto, nombre, teléfono).
const profileRoute = computed(() => (user.value?.role === 'barber' ? 'barber.profile.edit' : 'account.edit'));

const links = computed(() => {
    if (onHome.value) return publicLinks();
    const role = user.value?.role;
    if (role === 'admin') {
        return [
            { label: 'Panel', route: 'admin.dashboard' },
            { label: 'Servicios', route: 'admin.services.index' },
            { label: 'Barberos', route: 'admin.barbers.index' },
            { label: 'Productos', route: 'admin.products.index' },
            { label: 'Usuarios', route: 'admin.users.index' },
            { label: 'Pagos', route: 'admin.payments.index' },
            { label: 'Reportes', route: 'admin.reports.index' },
        ];
    }
    if (role === 'barber') {
        return [
            { label: 'Inicio', route: 'barber.dashboard' },
            { label: 'Agenda', route: 'barber.agenda' },
            { label: 'Ganancias', route: 'barber.earnings' },
            { label: 'Productos', route: 'barber.products.index' },
            { label: 'Reportes', route: 'barber.reports.*', href: 'barber.reports.index' },
            { label: 'Horario', route: 'barber.schedule.edit' },
            { label: 'Mi perfil', route: 'barber.profile.edit' },
        ];
    }
    if (role === 'client') {
        return [
            { label: 'Reservar', route: 'booking.create' },
            { label: 'Barberos', route: 'barbers.*', href: 'barbers.index' },
            { label: 'Mis citas', route: 'appointments.index' },
            { label: 'Mi perfil', route: 'account.edit' },
        ];
    }
    // Visitante: mismas secciones que el menú del Figma.
    return publicLinks();
});

// --- Resaltado del menú según la sección visible de la portada (scroll-spy) ---
const activeSection = ref('inicio');
let spyRaf = 0;
const spy = () => {
    spyRaf = 0;
    if (!onHome.value) return;
    const line = window.innerHeight * 0.4; // la sección que cruza el 40 % superior de la pantalla
    let current = 'inicio';
    for (const id of ['inicio', 'servicios', 'barberos', 'productos', 'galeria']) {
        const el = document.getElementById(id);
        if (el && el.getBoundingClientRect().top <= line) current = id;
    }
    // Al final de la página (CTA y pie) se mantiene Galería, la última sección del menú.
    activeSection.value = current;
};
const onSpyScroll = () => (spyRaf ||= requestAnimationFrame(spy));
const onEsc = (e) => e.key === 'Escape' && (menuOpen.value = false);
onMounted(() => {
    window.addEventListener('keydown', onEsc);
    window.addEventListener('scroll', onSpyScroll, { passive: true });
    window.addEventListener('resize', onSpyScroll);
    spy();
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onEsc);
    window.removeEventListener('scroll', onSpyScroll);
    window.removeEventListener('resize', onSpyScroll);
});
watch(onHome, () => setTimeout(spy, 50));

const isActive = (l) => (onHome.value && l.section ? activeSection.value === l.section : !l.url && route().current(l.route));

// En la portada, los enlaces a secciones se desplazan suave sin recargar la página.
const goTo = (e, l) => {
    if (!onHome.value || !l.section) return;
    const el = document.getElementById(l.section);
    if (!el) return;
    e.preventDefault();
    menuOpen.value = false;
    activeSection.value = l.section;
    el.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    history.replaceState(history.state, '', `#${l.section}`);
};

</script>

<template>
    <div class="relative min-h-screen overflow-x-clip bg-ink text-fg">
        <!-- Ambiente: luces verdes difusas + grano -->
        <div class="ambient" aria-hidden="true" />
        <div class="grain" aria-hidden="true" />

        <!-- Barra de progreso del scroll -->
        <div class="fixed inset-x-0 top-0 z-[55] h-[2px] origin-left bg-gradient-to-r from-jade via-neon to-mint shadow-[0_0_12px_#22e36b]" :style="{ transform: `scaleX(${progress})` }" aria-hidden="true" />

        <!-- Menú flotante de vidrio -->
        <header class="safe-x fixed inset-x-0 top-0 z-50 transition-all duration-500" :style="{ paddingTop: `calc(env(safe-area-inset-top, 0px) + ${scrolled ? '0.5rem' : '1rem'})` }">
            <div
                :class="[
                    'mx-auto flex max-w-7xl items-center gap-4 rounded-full border px-3 py-2 transition-all duration-500 sm:px-4',
                    scrolled || !fullBleed ? 'border-white/10 bg-ink/60 shadow-glass backdrop-blur-2xl' : 'border-white/5 bg-white/[0.03] backdrop-blur-md',
                ]"
            >
                <Link :href="route('home')" class="group flex items-center gap-2.5 pr-2" aria-label="Acicalao's Barber, inicio">
                    <img :src="logo" alt="" class="h-10 w-auto drop-shadow-[0_0_10px_rgba(34,227,107,0.35)] transition duration-500 group-hover:rotate-[-6deg] group-hover:scale-110" />
                    <span class="hidden leading-none sm:block">
                        <span class="block font-display text-2xl tracking-wider text-white/90">Acicalao's</span>
                        <span class="block text-[10px] font-medium tracking-[0.3em] text-neon/80 uppercase">Barber</span>
                    </span>
                </Link>

                <nav class="hidden min-w-0 flex-1 items-center justify-center gap-0.5 lg:flex">
                    <component
                        v-for="l in links"
                        :is="onHome && l.section ? 'a' : Link"
                        :key="l.label"
                        :href="l.url ?? route(l.href ?? l.route)"
                        :aria-current="isActive(l) ? 'page' : undefined"
                        @click="goTo($event, l)"
                        :class="[
                            'relative rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap transition duration-300 xl:px-4',
                            isActive(l) ? 'bg-neon/12 text-mint ring-1 ring-neon/40' : 'text-muted hover:bg-white/[0.06] hover:text-fg',
                        ]"
                    >
                        {{ l.label }}
                    </component>
                </nav>

                <div class="ml-auto flex shrink-0 items-center gap-1.5 lg:ml-0">
                    <template v-if="user">
                        <CampanaNotificaciones />
                        <Link
                            :href="route(profileRoute)"
                            :class="['group hidden items-center gap-2 rounded-full border p-1 text-sm transition sm:flex xl:pr-3', route().current(profileRoute) ? 'border-neon/40 bg-neon/10 text-mint' : 'border-white/10 bg-white/[0.04] text-muted hover:border-neon/30 hover:text-fg']"
                            title="Mi perfil"
                        >
                            <Avatar :src="user.avatar_url" :name="user.name" size="size-7 text-[11px]" class="ring-1 ring-neon/40" />
                            <span class="hidden xl:inline">{{ user.name.split(' ')[0] }}</span>
                        </Link>
                        <Link v-if="onHome && panelRoute" :href="route(panelRoute)" class="btn-primary hidden sm:inline-flex">Mi panel</Link>
                        <Link :href="route('logout')" method="post" as="button" class="btn-ghost hidden lg:inline-flex">Salir</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="btn-ghost">Ingresar</Link>
                        <Link :href="route('booking.create')" class="btn-primary hidden sm:inline-flex">Reservar cita</Link>
                    </template>
                    <button class="grid size-11 place-items-center rounded-full text-fg transition hover:bg-white/[0.08] lg:hidden" :aria-expanded="menuOpen" aria-controls="menu-movil" :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'" @click="menuOpen = !menuOpen">
                        <svg class="size-5 transition" :class="menuOpen && 'rotate-90'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path v-if="!menuOpen" d="M4 7h16M4 12h16M4 17h10" />
                            <path v-else d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Menú móvil -->
            <Transition name="page">
                <nav v-if="menuOpen" id="menu-movil" aria-label="Menú principal" class="glass-strong mx-auto bg-[#06130b]/95 mt-2 max-h-[calc(100dvh-6rem-env(safe-area-inset-top,0px))] overscroll-contain max-w-7xl overflow-y-auto rounded-3xl p-3 lg:hidden">
                    <component
                        v-for="l in links"
                        :is="onHome && l.section ? 'a' : Link"
                        :key="l.label"
                        :href="l.url ?? route(l.href ?? l.route)"
                        @click="goTo($event, l)"
                        :class="['block rounded-2xl px-4 py-3 font-medium transition', isActive(l) ? 'bg-neon/12 text-mint' : 'text-fg/85 hover:bg-white/[0.06]']"
                    >
                        {{ l.label }}
                    </component>
                    <div class="mt-2 border-t border-white/10 pt-2">
                        <Link v-if="user && onHome && panelRoute" :href="route(panelRoute)" class="btn-primary mb-2 w-full">Mi panel</Link>
                        <Link v-if="user && !links.some((l) => l.route === profileRoute)" :href="route(profileRoute)" class="flex items-center gap-3 rounded-2xl px-4 py-3 text-fg/85 hover:bg-white/[0.06]">
                            <Avatar :src="user.avatar_url" :name="user.name" size="size-7 text-[11px]" /> Mi perfil
                        </Link>
                        <Link v-if="user" :href="route('logout')" method="post" as="button" class="block w-full rounded-2xl px-4 py-3 text-left text-muted hover:bg-white/[0.06]">Salir</Link>
                        <Link v-else :href="route('booking.create')" class="btn-primary w-full">Reservar cita</Link>
                    </div>
                </nav>
            </Transition>
        </header>

        <main :class="['relative z-10', fullBleed ? '' : 'safe-x mx-auto max-w-7xl pt-[calc(6.5rem+env(safe-area-inset-top,0px))] pb-16 sm:pt-[calc(7rem+env(safe-area-inset-top,0px))]']">
            <Transition name="page" mode="out-in" appear>
                <div :key="$page.component">
                    <slot />
                </div>
            </Transition>
        </main>

        <footer v-if="!fullBleed" class="safe-bottom relative z-10 border-t border-white/5">
            <div class="safe-x mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 py-6 text-xs text-muted">
                <span class="flex items-center gap-2"><img :src="logo" alt="" class="h-6 w-auto opacity-80" /> Acicalao's Barber</span>
                <span>Estilo que ruge · {{ new Date().getFullYear() }}</span>
            </div>
        </footer>

        <PilaAvisos />
    </div>
</template>
