<script setup>
import { useAvisos } from '@/Composables/useAvisos';

const { toasts, dismiss } = useAvisos();
const styles = {
    success: 'border-neon/40 text-mint',
    error: 'border-danger/50 text-[#ffb3ba]',
    info: 'border-info/40 text-info',
};
const icons = { success: '✓', error: '!', info: 'i' };
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-[max(1rem,env(safe-area-inset-bottom))] z-[80] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6" aria-live="polite">
        <TransitionGroup name="list">
            <div
                v-for="t in toasts"
                :key="t.id"
                :class="['pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-2xl border bg-ink/80 px-4 py-3 text-sm font-medium shadow-glass backdrop-blur-2xl', styles[t.type]]"
            >
                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-current/15 text-xs font-bold">{{ icons[t.type] }}</span>
                <span class="flex-1 text-fg">{{ t.message }}</span>
                <button class="tap -mr-1 grid size-8 place-items-center rounded-full text-muted hover:text-fg" aria-label="Cerrar" @click="dismiss(t.id)">✕</button>
            </div>
        </TransitionGroup>
    </div>
</template>
