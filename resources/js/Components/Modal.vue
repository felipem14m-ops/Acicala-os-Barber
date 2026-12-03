<script setup>
import { watch, onBeforeUnmount } from 'vue';

const props = defineProps({ show: Boolean, title: String, maxWidth: { type: String, default: 'max-w-lg' } });
const emit = defineEmits(['close']);

const onKey = (e) => e.key === 'Escape' && props.show && emit('close');
watch(
    () => props.show,
    (open) => {
        document.body.style.overflow = open ? 'hidden' : '';
        open ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
    },
    { immediate: true },
);
onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="show" role="dialog" aria-modal="true" :aria-label="title" class="fixed inset-0 z-[70] flex items-end justify-center bg-ink/70 p-0 backdrop-blur-sm sm:items-center sm:p-4" @click.self="emit('close')">
                <Transition name="page" appear>
                    <div :class="['glass-strong max-h-[92dvh] w-full overflow-y-auto overscroll-contain rounded-t-[2rem] bg-deep/80 p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:rounded-[2rem] sm:p-8', maxWidth]">
                        <div class="mb-4 flex items-start justify-between gap-4">
                            <h2 class="min-w-0 font-display text-3xl tracking-wide break-words uppercase">{{ title }}</h2>
                            <button class="-mt-1 -mr-1 grid size-11 shrink-0 place-items-center rounded-full text-muted transition hover:bg-white/10 hover:text-fg" aria-label="Cerrar" @click="emit('close')">✕</button>
                        </div>
                        <slot />
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
