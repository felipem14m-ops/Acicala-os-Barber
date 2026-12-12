<script setup>
import { ref } from 'vue';

/**
 * Campo de contraseña accesible: botón para mostrar/ocultar y aviso de Bloq Mayús.
 * Al enviar el formulario la contraseña vuelve a ocultarse (no queda visible en pantalla).
 */
defineOptions({ inheritAttrs: false });
const model = defineModel({ type: String, default: '' });
defineProps({ id: { type: String, required: true }, invalid: Boolean, describedby: { type: String, default: undefined } });

const visible = ref(false);
const capsLock = ref(false);
const checkCaps = (e) => (capsLock.value = !!e.getModifierState?.('CapsLock'));

defineExpose({ hide: () => (visible.value = false) });
</script>

<template>
    <div>
        <div class="relative">
            <input
                v-bind="$attrs"
                :id="id"
                v-model="model"
                :type="visible ? 'text' : 'password'"
                class="input pr-12"
                :aria-invalid="invalid || undefined"
                :aria-describedby="[describedby, capsLock ? `${id}-caps` : null].filter(Boolean).join(' ') || undefined"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                @keydown="checkCaps"
                @keyup="checkCaps"
                @blur="capsLock = false"
            />
            <button
                type="button"
                class="absolute inset-y-0 right-1 my-auto grid size-10 place-items-center rounded-xl text-muted transition hover:text-fg focus-visible:outline-2 focus-visible:outline-neon"
                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                :aria-pressed="visible"
                :aria-controls="id"
                @click="visible = !visible"
            >
                <svg v-if="visible" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" /><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" /><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" /><line x1="2" x2="22" y1="2" y2="22" /></svg>
                <svg v-else class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
            </button>
        </div>
        <p v-if="capsLock" :id="`${id}-caps`" class="mt-1.5 flex items-center gap-1.5 text-xs text-warn" role="status">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 3 12h5v8h8v-8h5z" /></svg>
            Bloq Mayús está activado
        </p>
    </div>
</template>
