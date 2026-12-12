<script setup>
import { computed } from 'vue';

/**
 * Campo de dinero en pesos: muestra separador de miles con punto (35.000)
 * mientras se escribe y entrega un entero (o null si está vacío).
 */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: [Number, null], default: null });
defineProps({ placeholder: { type: String, default: '0' } });

const display = computed(() => (model.value === null || model.value === undefined || model.value === '' ? '' : new Intl.NumberFormat('es-CO').format(model.value)));

const onInput = (e) => {
    const digits = e.target.value.replace(/\D/g, '').slice(0, 10);
    model.value = digits ? Number(digits) : null;
    // Reescribe el valor formateado aunque el número no cambie (p. ej. al teclear una letra).
    e.target.value = digits ? new Intl.NumberFormat('es-CO').format(Number(digits)) : '';
};
</script>

<template>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-graphite" aria-hidden="true">$</span>
        <input v-bind="$attrs" :value="display" type="text" inputmode="numeric" autocomplete="off" class="input pl-7" :placeholder="placeholder" @input="onInput" />
    </div>
</template>
