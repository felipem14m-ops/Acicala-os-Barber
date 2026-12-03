<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';

/** Visor de fotos a pantalla completa: flechas del teclado, Esc y deslizar en el celular. */
const props = defineProps({ items: Array, index: { type: Number, default: null } });
const emit = defineEmits(['update:index']);

const current = computed(() => (props.index === null ? null : props.items[props.index]));
const go = (step) => emit('update:index', (props.index + step + props.items.length) % props.items.length);
const close = () => emit('update:index', null);

const onKey = (e) => {
    if (props.index === null) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowRight') go(1);
    if (e.key === 'ArrowLeft') go(-1);
};
watch(
    () => props.index !== null,
    (open) => {
        document.body.style.overflow = open ? 'hidden' : '';
        open ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
    },
);
onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});

let startX = 0;
const touchStart = (e) => (startX = e.touches[0].clientX);
const touchEnd = (e) => {
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1);
};
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="current" class="fixed inset-0 z-50 flex flex-col bg-ink/90 backdrop-blur-xl" @click.self="close" @touchstart.passive="touchStart" @touchend="touchEnd">
                <div class="flex items-center justify-between p-4 text-white">
                    <span class="text-sm text-white/60">{{ index + 1 }} / {{ items.length }}</span>
                    <button class="rounded-lg p-2 text-xl hover:bg-white/10" aria-label="Cerrar" @click="close">✕</button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-4" @click.self="close">
                    <button v-if="items.length > 1" class="absolute left-2 hidden glass rounded-full p-3 text-white hover:bg-white/20 sm:block" aria-label="Anterior" @click="go(-1)">‹</button>
                    <Transition name="fade" mode="out-in">
                        <img :key="current.id" :src="current.url" :alt="current.caption || 'Corte del portafolio'" class="max-h-full max-w-full rounded-2xl object-contain shadow-2xl" />
                    </Transition>
                    <button v-if="items.length > 1" class="absolute right-2 hidden glass rounded-full p-3 text-white hover:bg-white/20 sm:block" aria-label="Siguiente" @click="go(1)">›</button>
                </div>
                <p class="p-4 text-center text-white/80">{{ current.caption }}</p>
            </div>
        </Transition>
    </Teleport>
</template>
