<script setup>
import Cargando from './Cargando.vue';

defineProps({
    variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger-ghost
    loading: Boolean,
    disabled: Boolean,
    type: { type: String, default: 'button' },
    block: Boolean,
});

// primary = verde neón con brillo · secondary = verde translúcido · ghost = vidrio · danger-ghost = acción destructiva
const variants = {
    primary: 'btn-primary',
    secondary: 'btn-green',
    ghost: 'btn-glass',
    'danger-ghost': 'btn text-danger hover:bg-danger/10',
};
</script>

<template>
    <button :type="type" :disabled="disabled || loading" :class="[variants[variant], block && 'w-full']">
        <Cargando v-if="loading" class="size-4" />
        <slot />
    </button>
</template>
