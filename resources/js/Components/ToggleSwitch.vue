<script setup>
/**
 * Interruptor de estado (activo / inactivo).
 * Encendido: pista verde translúcida con perilla neón. Apagado: pista gris con perilla gris.
 * Muestra el texto del estado al lado para que no dependa solo del color.
 */
defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, required: true },
    disabled: Boolean,
    showText: { type: Boolean, default: true },
});
defineEmits(['toggle']);
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="modelValue"
        :aria-label="label"
        :disabled="disabled"
        class="tap group inline-flex items-center gap-2.5 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neon disabled:cursor-not-allowed disabled:opacity-40"
        @click="$emit('toggle')"
    >
        <span
            :class="[
                'relative h-6 w-11 shrink-0 rounded-full border transition-colors duration-300',
                modelValue ? 'border-neon/60 bg-neon/20' : 'border-white/15 bg-white/[0.06]',
            ]"
        >
            <span
                :class="[
                    'absolute top-1/2 left-[3px] size-[18px] -translate-y-1/2 rounded-full transition-all duration-300',
                    modelValue ? 'translate-x-5 bg-neon shadow-[0_0_10px_rgb(34_227_107_/_0.7)]' : 'bg-white/55',
                ]"
            />
        </span>
        <span v-if="showText" :class="['w-14 text-left text-xs font-medium', modelValue ? 'text-mint/90' : 'text-muted']">{{ modelValue ? 'Activo' : 'Inactivo' }}</span>
    </button>
</template>
