<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { money } from '@/Composables/formato';

/**
 * Carrusel 3D de productos en anillo elíptico, animado con un resorte físico (requestAnimationFrame).
 * - Gira solo: se desliza a la siguiente tarjeta y se detiene un momento en cada una.
 * - Se puede arrastrar con mouse o dedo, con inercia; al soltar se acomoda en la tarjeta más cercana.
 * - El anillo se ensancha según la cantidad de productos; solo se dibujan las tarjetas visibles.
 * - Solo se detiene si la pestaña no está visible.
 */
const props = defineProps({
    products: { type: Array, required: true },
    interval: { type: Number, default: 4000 },
});

// Con pocos productos el anillo se ve vacío: se repiten hasta tener al menos 6 caras.
const faces = computed(() => {
    const list = props.products;
    if (!list.length) return [];
    return Array.from({ length: Math.max(1, Math.ceil(6 / list.length)) }, () => list).flat();
});
const count = computed(() => faces.value.length);

const stage = ref(null);
const stageWidth = ref(1200);
const cardWidth = ref(260);
const maxSlots = ref(9);
const reduced = ref(false);

// ---------- Geometría ----------
const slots = computed(() => Math.min(count.value, maxSlots.value));
const half = computed(() => Math.floor(slots.value / 2));
const step = computed(() => (2 * Math.PI) / Math.max(slots.value, 3));
const radiusX = computed(() => {
    const needed = (cardWidth.value * 0.66) / Math.sin(Math.PI / Math.max(3, slots.value));
    return Math.min(needed, Math.max(cardWidth.value * 0.6, stageWidth.value / 2 - cardWidth.value * 0.42));
});
const radiusZ = computed(() => Math.min(radiusX.value * 0.5, 480));
/** Píxeles en pantalla que separan dos tarjetas al frente: convierte arrastre en giro. */
const pxPerStep = computed(() => Math.max(60, Math.sin(step.value) * radiusX.value));

// ---------- Física (resorte críticamente amortiguado) ----------
const pos = ref(0); // posición continua del anillo (1 = una tarjeta)
let target = 0;
let velocity = 0;
let frame = null;
let last = 0;
const STIFFNESS = 38;
const DAMPING = 2 * Math.sqrt(STIFFNESS); // sin rebote, llegada suave

const tick = (now) => {
    const dt = Math.min(0.05, (now - last) / 1000 || 0.016);
    last = now;
    if (!dragging) {
        const force = STIFFNESS * (target - pos.value) - DAMPING * velocity;
        velocity += force * dt;
        pos.value += velocity * dt;
        if (Math.abs(target - pos.value) < 0.0005 && Math.abs(velocity) < 0.0005) {
            pos.value = target;
            velocity = 0;
            frame = null;
            return;
        }
    }
    frame = requestAnimationFrame(tick);
};
const animate = () => {
    if (reduced.value && !dragging) {
        pos.value = target;
        return;
    }
    if (!frame) {
        last = performance.now();
        frame = requestAnimationFrame(tick);
    }
};
const moveTo = (t) => {
    target = t;
    animate();
};

// ---------- Rotación automática ----------
let timer = null;
const stopAuto = () => {
    clearInterval(timer);
    timer = null;
};
const startAuto = () => {
    stopAuto();
    if (count.value < 2) return;
    timer = setInterval(() => !dragging && moveTo(Math.round(target) + 1), reduced.value ? props.interval * 2 : props.interval);
};
watch(count, startAuto);
const onVisibility = () => (document.hidden ? stopAuto() : startAuto());

const next = () => (moveTo(Math.round(target) + 1), startAuto());
const prev = () => (moveTo(Math.round(target) - 1), startAuto());

// ---------- Arrastre con inercia ----------
let dragging = false;
let dragStartX = 0;
let dragStartPos = 0;
let lastX = 0;
let lastT = 0;
let dragVelocity = 0;
let moved = 0;

const onPointerDown = (e) => {
    if (e.button !== undefined && e.button !== 0) return;
    dragging = true;
    moved = 0;
    dragStartX = lastX = e.clientX;
    dragStartPos = pos.value;
    lastT = performance.now();
    dragVelocity = 0;
    velocity = 0;
    stopAuto();
    animate();
};
const onPointerMove = (e) => {
    if (!dragging) return;
    const now = performance.now();
    const dx = e.clientX - lastX;
    moved = Math.max(moved, Math.abs(e.clientX - dragStartX));
    if (moved > 4) stage.value?.setPointerCapture?.(e.pointerId);
    pos.value = dragStartPos - (e.clientX - dragStartX) / pxPerStep.value;
    dragVelocity = 0.8 * dragVelocity + 0.2 * (-dx / pxPerStep.value / Math.max(1, now - lastT)) * 1000;
    lastX = e.clientX;
    lastT = now;
};
const onPointerUp = () => {
    if (!dragging) return;
    dragging = false;
    velocity = dragVelocity;
    // Inercia: proyecta la velocidad y se acomoda en la tarjeta más cercana.
    moveTo(Math.round(pos.value + dragVelocity * 0.22));
    startAuto();
};

// ---------- Tarjetas visibles ----------
const wrap = (i) => ((i % count.value) + count.value) % count.value;
const active = computed(() => wrap(Math.round(pos.value)));

/** Solo se dibujan las tarjetas cercanas al frente (rinde igual con 100 productos). */
const visible = computed(() => {
    if (!count.value) return [];
    const center = Math.round(pos.value);
    const reach = Math.min(half.value + 1, Math.floor((count.value - 1) / 2));
    const items = [];
    for (let k = center - reach; k <= center + reach; k++) {
        const d = k - pos.value;
        const fade = Math.max(0, Math.min(1, half.value + 0.75 - Math.abs(d)));
        if (fade <= 0) continue;
        const angle = d * step.value;
        const near = Math.max(0, 1 - Math.abs(d) / (half.value + 1)); // 1 = al frente
        const scale = 0.82 + near * 0.18;
        items.push({
            key: wrap(k) + ':' + Math.floor((k - wrap(k)) / count.value),
            index: wrap(k),
            product: faces.value[wrap(k)],
            front: Math.abs(d) < 0.5,
            style: {
                transform: `translate3d(${(Math.sin(angle) * radiusX.value).toFixed(2)}px, 0, ${((Math.cos(angle) - 1) * radiusZ.value).toFixed(2)}px) rotateY(${(angle * 57.2958 * 0.7).toFixed(2)}deg) scale(${scale.toFixed(4)})`,
                opacity: (fade * (0.35 + near * 0.65)).toFixed(3),
                filter: `brightness(${(0.4 + near * 0.6).toFixed(3)}) saturate(${(0.6 + near * 0.4).toFixed(3)})`,
            },
        });
    }
    return items;
});

const onCardClick = (k) => {
    if (moved > 4) return; // fue un arrastre, no un clic
    const center = Math.round(target);
    let d = k - wrap(center);
    if (d > count.value / 2) d -= count.value;
    if (d < -count.value / 2) d += count.value;
    moveTo(center + d);
    startAuto();
};

// ---------- Medidas ----------
const measure = () => {
    const w = window.innerWidth;
    cardWidth.value = w >= 1280 ? 280 : w >= 1024 ? 250 : w >= 640 ? 220 : 180;
    maxSlots.value = w >= 1280 ? 11 : w >= 1024 ? 9 : w >= 640 ? 7 : 5;
    stageWidth.value = stage.value?.clientWidth ?? w;
};

onMounted(() => {
    reduced.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    measure();
    window.addEventListener('resize', measure);
    document.addEventListener('visibilitychange', onVisibility);
    startAuto();
});
onBeforeUnmount(() => {
    stopAuto();
    cancelAnimationFrame(frame);
    window.removeEventListener('resize', measure);
    document.removeEventListener('visibilitychange', onVisibility);
});

const current = computed(() => faces.value[active.value]);
const currentNumber = computed(() => (props.products.length ? (active.value % props.products.length) + 1 : 0));
</script>

<template>
    <div
        class="relative select-none"
        role="region"
        aria-roledescription="carrusel"
        aria-label="Productos destacados"
        tabindex="0"
        @keydown.right.prevent="next"
        @keydown.left.prevent="prev"
    >
        <!-- Escenario 3D -->
        <div
            ref="stage"
            class="relative cursor-grab touch-pan-y overflow-hidden [perspective:1800px] [perspective-origin:50%_30%] active:cursor-grabbing"
            :style="{ height: `${Math.round(cardWidth * 1.25) + 90}px` }"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerUp"
            @pointerleave="onPointerUp"
        >
            <!-- Luz ambiental del piso -->
            <div
                class="pointer-events-none absolute bottom-2 left-1/2 h-28 -translate-x-1/2 rounded-[100%] bg-neon/[0.16] blur-[60px]"
                :style="{ width: `${Math.round(radiusX * 2 + cardWidth)}px` }"
                aria-hidden="true"
            />

            <ul
                class="absolute top-[28px] left-1/2 [transform-style:preserve-3d]"
                :style="{ width: `${cardWidth}px`, height: `${Math.round(cardWidth * 1.25)}px`, marginLeft: `${-cardWidth / 2}px` }"
            >
                <li
                    v-for="f in visible"
                    :key="f.key"
                    class="absolute inset-0 will-change-transform"
                    :style="f.style"
                    :aria-hidden="!f.front"
                >
                    <article
                        :class="[
                            'relative size-full overflow-hidden rounded-[30px] border bg-ink transition-[border-color,box-shadow] duration-700 ease-out',
                            f.front ? 'border-white/25 shadow-[0_40px_80px_-20px_rgb(0_0_0_/_0.8),0_0_40px_-8px_rgb(34_227_107_/_0.35)]' : 'border-white/[0.08] shadow-[0_30px_60px_-20px_rgb(0_0_0_/_0.7)]',
                        ]"
                        @click="onCardClick(f.index)"
                    >
                        <img :src="f.product.photo_url" :alt="f.front ? f.product.name : ''" draggable="false" loading="lazy" decoding="async" class="pointer-events-none absolute inset-0 size-full object-cover" />
                        <!-- Brillo de vidrio superior y degradado inferior para el texto -->
                        <div class="absolute inset-0 bg-gradient-to-b from-white/[0.10] via-transparent to-transparent" aria-hidden="true" />
                        <div class="absolute inset-x-0 bottom-0 h-3/5 bg-gradient-to-t from-ink via-ink/70 to-transparent" aria-hidden="true" />

                        <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-4">
                            <span v-if="f.product.category" class="rounded-full bg-black/35 px-3 py-1 text-[11px] font-medium tracking-wide text-white/85 backdrop-blur-md">{{ f.product.category }}</span>
                            <span v-if="f.product.last_units" class="rounded-full bg-warn px-2.5 py-1 text-[11px] font-semibold text-ink">Últimas unidades</span>
                        </div>

                        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-1 p-5">
                            <h3 class="line-clamp-2 text-lg leading-tight font-semibold tracking-[-0.01em] text-white">{{ f.product.name }}</h3>
                            <p class="text-2xl font-semibold tracking-[-0.02em] text-neon tabular-nums">{{ money(f.product.price) }}</p>
                        </div>
                    </article>
                </li>
            </ul>
        </div>

        <!-- Anuncio para lectores de pantalla -->
        <p class="sr-only" aria-live="polite">{{ current ? `${current.name}, ${money(current.price)}` : '' }}</p>

        <!-- Controles discretos -->
        <div v-if="count > 1" class="mt-2 flex items-center justify-center gap-5">
            <button type="button" class="grid size-10 place-items-center rounded-full bg-white/[0.07] text-white/80 backdrop-blur-md transition hover:bg-white/[0.14] hover:text-white" aria-label="Anterior" @click="prev">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
            </button>
            <div class="flex min-w-24 flex-col items-center gap-2">
                <span class="text-xs tracking-wide text-muted tabular-nums"><span class="text-fg">{{ currentNumber }}</span> / {{ products.length }}</span>
                <span class="block h-[3px] w-24 overflow-hidden rounded-full bg-white/10" aria-hidden="true">
                    <span class="block h-full rounded-full bg-white/80 transition-[width] duration-700 ease-out" :style="{ width: `${(currentNumber / products.length) * 100}%` }" />
                </span>
            </div>
            <button type="button" class="grid size-10 place-items-center rounded-full bg-white/[0.07] text-white/80 backdrop-blur-md transition hover:bg-white/[0.14] hover:text-white" aria-label="Siguiente" @click="next">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
            </button>
        </div>
    </div>
</template>
