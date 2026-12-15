<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import TarjetaBarbero from '@/Components/TarjetaBarbero.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import EncabezadoSeccion from '@/Components/EncabezadoSeccion.vue';
import CarruselProductos from '@/Components/CarruselProductos.vue';
import TarjetaServicio from '@/Components/TarjetaServicio.vue';
import { money } from '@/Composables/formato';
import logo from '../../images/brand/logo.webp';
import mural from '../../images/brand/mural.webp';
import corte from '../../images/brand/corte.webp';
import fachada from '../../images/brand/fachada.webp';

const props = defineProps({ services: Array, barbers: Array, products: { type: Array, default: () => [] } });

// Si no ha iniciado sesión, Laravel lo lleva al login y luego de vuelta a reservar.
const bookHref = computed(() => route('booking.create'));

const rated = computed(() => props.barbers.filter((b) => b.rating));
const bestRating = computed(() => (rated.value.length ? Math.max(...rated.value.map((b) => b.rating)) : null));
const reviews = computed(() => props.barbers.reduce((n, b) => n + (b.reviews_count ?? 0), 0));
const fromPrice = computed(() => (props.services.length ? Math.min(...props.services.map((s) => s.price)) : null));

const stats = computed(() =>
    [
        bestRating.value && { value: `${bestRating.value.toFixed(1)}★`, label: 'Calificación' },
        reviews.value && { value: `+${reviews.value}`, label: 'Reseñas' },
        props.barbers.length && { value: props.barbers.length, label: props.barbers.length === 1 ? 'Barbero pro' : 'Barberos pro' },
        !reviews.value && fromPrice.value && { value: money(fromPrice.value), label: 'Desde' },
    ]
        .filter(Boolean)
        .slice(0, 3),
);
</script>

<template>
    <Head title="Inicio" />

    <!-- ===================== 1 · HERO ===================== -->
    <section id="inicio" class="relative isolate overflow-hidden bg-ink">
        <div class="pointer-events-none absolute -top-10 right-[-10%] -z-10 size-[760px] rounded-full bg-neon/25 blur-[160px]" aria-hidden="true" />
        <div class="pointer-events-none absolute bottom-[-20%] left-[-12%] -z-10 size-[500px] rounded-full bg-jade/20 blur-[140px]" aria-hidden="true" />

        <div class="mx-auto grid min-h-[100svh] max-w-7xl items-center gap-10 pt-28 pb-16 lg:h-[100svh] lg:grid-cols-[1.05fr_1fr] lg:gap-10 lg:pt-24 lg:pb-10 safe-x-wide">
            <!-- Contenido -->
            <div v-parallax="{ speed: 0.1, fade: true }" class="relative z-10 flex flex-col items-start gap-5 lg:gap-[clamp(0.75rem,2.2svh,1.5rem)]">
                <div v-reveal class="glass-card inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-[13px] text-mint/90">
                    <span class="size-2 animate-pulse-glow rounded-full bg-neon" aria-hidden="true" />
                    Reserva en línea · confirmación al instante
                </div>

                <h1 v-inview class="display-xl">
                    <span class="line-mask"><span>Estilo</span></span>
                    <span class="line-mask"><span class="text-glow" style="--line-delay: 140ms">que ruge.</span></span>
                </h1>

                <p v-reveal="240" class="body-l max-w-[560px]">
                    Cortes, barba y diseños a navaja en Acicalao's Barber. Elige tu barbero, ve su portafolio y reserva tu turno en menos de un minuto.
                </p>

                <div v-reveal="340" class="flex w-full flex-col gap-3.5 sm:w-auto sm:flex-row">
                    <Link :href="bookHref" class="btn-primary">Reservar mi cita <span aria-hidden="true">→</span></Link>
                    <a href="#servicios" class="btn-glass">Ver servicios</a>
                </div>

                <dl v-if="stats.length" v-reveal="440" class="glass-card flex rounded-3xl px-2 py-[18px]">
                    <div v-for="s in stats" :key="s.label" class="flex flex-col gap-0.5 px-4 sm:px-[22px]">
                        <dd class="font-display text-4xl leading-none tracking-[0.01em] text-neon/90 sm:text-5xl">{{ s.value }}</dd>
                        <dt class="order-last text-[13px] text-muted">{{ s.label }}</dt>
                    </div>
                </dl>
            </div>

            <!-- Mural + logo flotante -->
            <div class="relative mx-auto w-full max-w-[640px] lg:max-w-none">
                <div v-reveal="{ from: 'zoom', delay: 120 }" class="relative -mx-[20%] aspect-[4/5] overflow-hidden opacity-90 lg:-mr-[35%] lg:-ml-[30%] lg:aspect-auto lg:h-[min(82svh,760px)] [mask-image:radial-gradient(ellipse_closest-side_at_center,black_55%,transparent_100%)] [-webkit-mask-image:radial-gradient(ellipse_closest-side_at_center,black_55%,transparent_100%)]">
                    <div v-parallax="{ speed: -0.12, scale: 0.0003 }" class="absolute inset-x-0 top-[-12%] bottom-[-12%]">
                        <img :src="mural" alt="Mural de la calavera astronauta en Acicalao's Barber" class="size-full object-cover" fetchpriority="high" />
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-ink/70 via-transparent to-transparent" aria-hidden="true" />
                </div>
                <div v-parallax="-0.06" class="absolute -bottom-8 left-3 sm:-left-12 lg:-left-20" aria-hidden="true">
                    <div class="glass-strong grid h-32 w-[120px] animate-float lg:h-[clamp(7rem,17svh,10rem)] lg:w-[clamp(6.5rem,15svh,9.5rem)] place-items-center rounded-3xl">
                        <img :src="logo" alt="" class="h-[70%] w-auto drop-shadow-[0_0_20px_rgba(34,227,107,0.4)]" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== 2 · SERVICIOS ===================== -->
    <section v-if="services.length" id="servicios" class="section screen">
        <div class="section-rule" v-inview aria-hidden="true" />
        <div class="mx-auto flex max-w-7xl flex-col gap-8 py-14 lg:gap-[clamp(1.25rem,3.5svh,2.5rem)] lg:py-8 safe-x-wide">
            <EncabezadoSeccion eyebrow="Servicios y precios" title="Elige tu estilo" lead="Precios claros, duración real. Toca un servicio para reservarlo directo." />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[repeat(auto-fit,minmax(210px,1fr))] lg:gap-5">
                <div v-for="(s, i) in services" :key="s.id" v-reveal="(i % 4) * 80">
                    <TarjetaServicio :service="s" :href="bookHref" />
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== 3 · BARBEROS ===================== -->
    <section id="barberos" class="section screen">
        <div class="section-rule" v-inview aria-hidden="true" />
        <div class="mx-auto flex max-w-7xl flex-col gap-8 py-14 lg:gap-[clamp(1.25rem,3.5svh,2.5rem)] lg:py-8 safe-x-wide">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <EncabezadoSeccion eyebrow="El equipo" title="Nuestros barberos" lead="Mira el portafolio y las calificaciones de cada barbero antes de reservar." />
                <Link v-if="barbers.length > 3" v-reveal="200" :href="route('barbers.index')" class="btn-glass">Ver todos →</Link>
            </div>
            <EstadoVacio v-if="!barbers.length" title="Pronto conocerás a nuestro equipo" text="Estamos preparando los perfiles de nuestros barberos." />
            <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="(b, i) in barbers.slice(0, 3)" :key="b.id" v-reveal="(i % 3) * 100">
                    <TarjetaBarbero :barber="b" />
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== 3.5 · PRODUCTOS (carrusel) ===================== -->
    <section v-if="products.length" id="productos" class="section screen">
        <div class="section-rule" v-inview aria-hidden="true" />
        <div class="mx-auto flex max-w-7xl flex-col gap-8 py-14 lg:gap-[clamp(1.25rem,3.5svh,2.5rem)] lg:py-8 safe-x-wide">
            <EncabezadoSeccion eyebrow="Tienda" title="Lleva el estilo a casa" lead="Ceras, minoxidil, lociones y más. Pídelos en tu próxima visita." />
            <div v-reveal="{ delay: 150 }">
                <CarruselProductos :products="products" />
            </div>
        </div>
    </section>

    <!-- ===================== 4 · GALERÍA / MURAL ===================== -->
    <section id="galeria" class="section screen relative isolate overflow-hidden bg-deep">
        <div class="section-rule" v-inview aria-hidden="true" />
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <div v-parallax="{ speed: 0.14, scale: 0.0003 }" class="absolute inset-x-0 top-[-35%] bottom-[-35%]">
                <img :src="mural" alt="" loading="lazy" class="size-full object-cover opacity-60" />
            </div>
            <div class="absolute inset-0 bg-gradient-to-r from-ink/95 to-ink/10" />
            <div class="absolute inset-0 bg-gradient-to-b from-ink/60 via-transparent to-ink/80" />
        </div>

        <div class="mx-auto grid max-w-7xl items-center gap-8 py-14 lg:grid-cols-[minmax(0,460px)_1fr] lg:gap-12 lg:py-8 safe-x-wide">
            <div v-reveal="{ from: 'left' }" class="glass-card flex flex-col gap-4 rounded-[32px] p-7 sm:p-9">
                <p v-reveal="80" class="overline-label">Nuestro mural</p>
                <h2 v-inview class="display-l"><span class="line-mask"><span style="--line-delay: 120ms">Un local que</span></span><span class="line-mask"><span class="text-glow" style="--line-delay: 260ms">no se olvida</span></span></h2>
                <p v-reveal="380" class="text-[15px] leading-[1.55] text-muted">El mural de la calavera astronauta es nuestra firma: verde neón, cristales y actitud. Ven a conocerlo.</p>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:ml-auto lg:w-[min(616px,calc(66svh*1.5))]">
                <figure v-reveal="{ from: 'right', delay: 100 }" class="group relative aspect-[3/4] overflow-hidden rounded-[28px] border border-white/[0.14]">
                    <img :src="corte" alt="Barbero haciendo un degradado en Acicalao's" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-105" />
                    <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/90 to-transparent p-5 font-display text-3xl tracking-[0.01em] text-mint/90">Corte</figcaption>
                </figure>
                <figure v-reveal="{ from: 'right', delay: 240 }" class="group relative aspect-[3/4] overflow-hidden rounded-[28px] border border-white/[0.14]">
                    <img :src="fachada" alt="Fachada de la barbería Acicalao's de noche" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-105" />
                    <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/90 to-transparent p-5 font-display text-3xl tracking-[0.01em] text-mint/90">Fachada</figcaption>
                </figure>
            </div>
        </div>
    </section>

    <!-- ===================== 5 · CTA + 6 · PIE (última pantalla) ===================== -->
    <div class="flex flex-col lg:min-h-[100svh]">
    <section class="section flex flex-1 flex-col justify-center">
        <div class="section-rule" v-inview aria-hidden="true" />
        <div class="mx-auto max-w-7xl py-16 lg:py-20 safe-x-wide">
            <div v-reveal="{ from: 'zoom' }" class="relative flex flex-col items-start justify-between gap-8 overflow-hidden rounded-[40px] border border-neon/70 bg-gradient-to-br from-neon/[0.22] to-[#05331c]/35 px-8 py-10 shadow-[0_20px_50px_-10px_rgb(0_0_0_/_0.45)] backdrop-blur-md sm:px-14 sm:py-12 lg:flex-row lg:items-center">
                <div class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full bg-neon/25 blur-[100px]" aria-hidden="true" />
                <div class="relative flex flex-col gap-2">
                    <h2 v-inview class="display-l"><span class="line-mask"><span style="--line-delay: 150ms">¿Listo para tu próximo corte?</span></span></h2>
                    <p v-reveal="300" class="text-lg leading-[1.6] text-mint/85">Reserva en línea y llega directo a la silla.</p>
                </div>
                <Link :href="bookHref" class="btn-primary relative shrink-0">Reservar ahora <span aria-hidden="true">→</span></Link>
            </div>
        </div>
    </section>

    <!-- ===================== 6 · PIE DE PÁGINA ===================== -->
    <footer class="safe-bottom border-t border-white/[0.14]">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 py-10 lg:flex-row lg:items-center lg:justify-between safe-x-wide">
            <span class="flex items-center gap-3">
                <img :src="logo" alt="" class="h-12 w-auto" />
                <span class="font-display text-4xl leading-none tracking-[0.01em] text-white/90 sm:text-5xl">Acicalao's Barber</span>
            </span>
            <nav class="flex flex-wrap gap-x-6 gap-y-1 text-[15px] text-muted [&>*]:inline-flex [&>*]:min-h-11 [&>*]:items-center" aria-label="Enlaces del pie de página">
                <a href="#servicios" class="transition hover:text-neon">Servicios</a>
                <Link :href="route('barbers.index')" class="transition hover:text-neon">Barberos</Link>
                <a href="#productos" class="transition hover:text-neon">Productos</a>
                <a href="#galeria" class="transition hover:text-neon">Galería</a>
                <Link :href="bookHref" class="transition hover:text-neon">Reservar cita</Link>
            </nav>
        </div>
        <!-- Créditos -->
        <div class="border-t border-white/[0.08]">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 py-5 text-[13px] text-muted sm:flex-row sm:items-center sm:justify-between safe-x-wide">
                <span>© {{ new Date().getFullYear() }} Acicalao's Barber · Todos los derechos reservados</span>
                <dl class="flex flex-col gap-1 sm:flex-row sm:gap-6">
                    <div class="flex gap-1.5"><dt class="text-graphite">Administrador:</dt><dd class="font-medium text-fg/90">Franck Camilo</dd></div>
                    <div class="flex gap-1.5"><dt class="text-graphite">Desarrollado por:</dt><dd class="font-medium text-neon/90">Andres Felipe Montes Avirama</dd></div>
                </dl>
            </div>
        </div>
    </footer>
    </div>
</template>
