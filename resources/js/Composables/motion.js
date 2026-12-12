/**
 * Efectos visuales al hacer scroll, sin librerías.
 *
 *  v-reveal                 -> aparece (sube + desenfoque) al entrar en pantalla
 *  v-reveal="{ delay: 120, from: 'left' | 'right' | 'zoom' }"
 *  v-parallax="0.25"        -> se desplaza más lento/rápido que el scroll
 *  v-parallax="{ speed: -0.2, scale: 0.0002, fade: true }"
 *  v-spotlight              -> luz verde que sigue al cursor dentro de la tarjeta
 *  v-inview                 -> solo agrega .is-visible al entrar (separadores, títulos por línea)
 *  v-tilt                   -> inclinación 3D suave siguiendo el cursor
 *
 * Todo respeta "reducir movimiento" del sistema operativo.
 */
import { onBeforeUnmount, onMounted, ref } from 'vue';

const reduced = () => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------- v-reveal ----------
let observer;
const getObserver = () => {
    observer ??= new IntersectionObserver(
        (entries) => {
            for (const e of entries) {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                } else if (e.boundingClientRect.top > 0) {
                    // Salió por abajo: se reinicia para que vuelva a animarse al bajar de nuevo.
                    e.target.classList.remove('is-visible');
                }
            }
        },
        { threshold: 0.15, rootMargin: '0px 0px -12% 0px' },
    );
    return observer;
};

// Al llegar al final de la página, lo que queda por mostrar se revela (el margen inferior
// del observador impediría que los últimos elementos se activen nunca).
let bottomWatch = false;
const revealAtBottom = () => {
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
        document.querySelectorAll('[data-reveal]:not(.is-visible), [data-inview]:not(.is-visible)').forEach((el) => el.classList.add('is-visible'));
    }
};
const watchBottom = () => {
    if (bottomWatch) return;
    bottomWatch = true;
    window.addEventListener('scroll', revealAtBottom, { passive: true });
};

export const reveal = {
    mounted(el, { value }) {
        const opts = typeof value === 'number' ? { delay: value } : value || {};
        el.dataset.reveal = opts.from || '';
        if (opts.delay) el.style.setProperty('--reveal-delay', `${opts.delay}ms`);
        if (reduced() || !('IntersectionObserver' in window)) {
            el.classList.add('is-visible');
            return;
        }
        getObserver().observe(el);
        watchBottom();
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

export const inview = {
    mounted(el) {
        el.dataset.inview = '';
        if (reduced() || !('IntersectionObserver' in window)) {
            el.classList.add('is-visible');
            return;
        }
        getObserver().observe(el);
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

// ---------- v-parallax ----------
const items = new Set();
let ticking = false;
const update = () => {
    ticking = false;
    const vh = window.innerHeight;
    for (const it of items) {
        const r = it.el.getBoundingClientRect();
        if (r.bottom < -200 || r.top > vh + 200) continue;
        // 0 cuando el centro del elemento está en el centro de la pantalla
        const offset = r.top + r.height / 2 - vh / 2;
        const y = -offset * it.speed;
        const s = it.scale ? 1 + Math.max(0, -offset) * it.scale : 1;
        it.el.style.transform = `translate3d(0, ${y.toFixed(1)}px, 0) scale(${s.toFixed(4)})`;
        if (it.fade) {
            const p = Math.min(1, Math.max(0, -r.top / (r.height * 0.8)));
            it.el.style.opacity = String(1 - p);
        }
    }
};
const onScroll = () => {
    if (!ticking) {
        ticking = true;
        requestAnimationFrame(update);
    }
};
const listen = (on) => {
    const fn = on ? 'addEventListener' : 'removeEventListener';
    window[fn]('scroll', onScroll, { passive: true });
    window[fn]('resize', onScroll);
};

export const parallax = {
    mounted(el, { value }) {
        if (reduced()) return;
        const opts = typeof value === 'number' ? { speed: value } : value || {};
        const it = { el, speed: opts.speed ?? 0.2, scale: opts.scale ?? 0, fade: !!opts.fade };
        el._parallax = it;
        el.style.willChange = 'transform';
        if (!items.size) listen(true);
        items.add(it);
        onScroll();
    },
    unmounted(el) {
        if (!el._parallax) return;
        items.delete(el._parallax);
        if (!items.size) listen(false);
    },
};

// ---------- v-spotlight ----------
export const spotlight = {
    mounted(el) {
        el.classList.add('spotlight');
        el._spot = (e) => {
            const r = el.getBoundingClientRect();
            el.style.setProperty('--mx', `${e.clientX - r.left}px`);
            el.style.setProperty('--my', `${e.clientY - r.top}px`);
        };
        el.addEventListener('pointermove', el._spot);
    },
    unmounted(el) {
        el.removeEventListener('pointermove', el._spot);
    },
};

// ---------- v-tilt ----------
const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;
export const tilt = {
    mounted(el, { value }) {
        if (reduced() || !finePointer()) return;
        const max = value ?? 6;
        el.classList.add('tilt');
        el._tiltMove = (e) => {
            const r = el.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            el.style.transform = `perspective(900px) rotateX(${(-y * max).toFixed(2)}deg) rotateY(${(x * max).toFixed(2)}deg) translateY(-4px)`;
        };
        el._tiltLeave = () => (el.style.transform = '');
        el.addEventListener('pointermove', el._tiltMove);
        el.addEventListener('pointerleave', el._tiltLeave);
    },
    unmounted(el) {
        el.removeEventListener('pointermove', el._tiltMove);
        el.removeEventListener('pointerleave', el._tiltLeave);
    },
};

export const MotionPlugin = {
    install(app) {
        app.directive('reveal', reveal);
        app.directive('parallax', parallax);
        app.directive('spotlight', spotlight);
        app.directive('inview', inview);
        app.directive('tilt', tilt);
    },
};

/** Progreso del scroll (0 a 1) y si ya se bajó un poco: para la barra superior y el menú. */
export function useScroll() {
    const progress = ref(0);
    const scrolled = ref(false);
    let raf = 0;
    const read = () => {
        raf = 0;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        progress.value = max > 0 ? window.scrollY / max : 0;
        scrolled.value = window.scrollY > 24;
    };
    const on = () => (raf ||= requestAnimationFrame(read));
    onMounted(() => {
        read();
        window.addEventListener('scroll', on, { passive: true });
        window.addEventListener('resize', on);
    });
    onBeforeUnmount(() => {
        window.removeEventListener('scroll', on);
        window.removeEventListener('resize', on);
    });
    return { progress, scrolled };
}
