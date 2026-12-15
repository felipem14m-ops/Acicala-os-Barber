<script setup>
import { ref } from 'vue';

/**
 * Estrellas de calificación.
 * - Solo lectura: <CalificacionEstrellas :value="4.5" :count="12" />
 * - Para elegir:  <CalificacionEstrellas v-model="form.rating" editable />
 */
const props = defineProps({
    value: { type: Number, default: null },
    modelValue: { type: Number, default: 0 },
    count: { type: Number, default: null },
    editable: Boolean,
    size: { type: String, default: 'size-4' },
});
const emit = defineEmits(['update:modelValue']);

const hover = ref(0);
const labels = ['Malo', 'Regular', 'Bueno', 'Muy bueno', 'Excelente'];
const shown = () => (props.editable ? hover.value || props.modelValue : props.value ?? 0);
const fill = (n) => Math.max(0, Math.min(1, shown() - (n - 1))) * 100;
</script>

<template>
    <div class="inline-flex items-center gap-1.5">
        <div class="flex" :role="editable ? 'radiogroup' : 'img'" :aria-label="editable ? 'Calificación' : `${value ?? 0} de 5 estrellas`" @mouseleave="hover = 0">
            <component
                :is="editable ? 'button' : 'span'"
                v-for="n in 5"
                :key="n"
                :type="editable ? 'button' : undefined"
                :role="editable ? 'radio' : undefined"
                :aria-checked="editable ? modelValue === n : undefined"
                :aria-label="editable ? `${n} - ${labels[n - 1]}` : undefined"
                :class="['relative', editable && 'cursor-pointer p-0.5 transition active:scale-90']"
                @mouseenter="editable && (hover = n)"
                @click="editable && emit('update:modelValue', n)"
            >
                <svg :class="[editable ? 'size-9' : size, 'text-white/15']" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z" /></svg>
                <span class="absolute inset-0 overflow-hidden" :class="editable && 'p-0.5'" :style="{ width: `${fill(n)}%` }">
                    <svg :class="[editable ? 'size-9' : size, 'text-neon drop-shadow-[0_0_6px_rgba(34,227,107,0.6)]']" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z" /></svg>
                </span>
            </component>
        </div>
        <span v-if="editable && (hover || modelValue)" class="text-sm font-medium text-muted">{{ labels[(hover || modelValue) - 1] }}</span>
        <span v-else-if="!editable && value" class="text-sm font-semibold">{{ value.toFixed(1) }}</span>
        <span v-if="!editable && count !== null" class="text-xs text-muted">({{ count }})</span>
    </div>
</template>
