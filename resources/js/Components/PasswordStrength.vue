<script setup>
import { computed } from 'vue';

/**
 * Requisitos de contraseña en vivo (los mismos que valida el servidor) y medidor de fortaleza.
 * La fortaleza premia la longitud, como recomienda NIST 800-63B.
 */
const props = defineProps({
    password: { type: String, default: '' },
    name: { type: String, default: '' },
    email: { type: String, default: '' },
    id: { type: String, default: 'password-rules' },
    columns: Boolean,
});

const normalize = (v) => v.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
const personal = computed(() =>
    normalize(`${props.name} ${props.email.split('@')[0] ?? ''}`)
        .split(/[\s._\-+]+/)
        .filter((p) => p.length >= 4),
);

const rules = computed(() => {
    const p = props.password;
    return [
        { label: 'Al menos 10 caracteres', ok: p.length >= 10 },
        { label: 'Una letra mayúscula y una minúscula', ok: /[a-zà-ÿñ]/.test(p) && /[A-ZÀ-ÝÑ]/.test(p) },
        { label: 'Al menos un número', ok: /\d/.test(p) },
        { label: 'Sin tu nombre ni tu correo', ok: !!p && !personal.value.some((part) => normalize(p).includes(part)) },
    ];
});
const passed = computed(() => rules.value.every((r) => r.ok));

/** 0–4: requisitos cumplidos + bonificación por longitud y símbolos. */
const score = computed(() => {
    const p = props.password;
    if (!p) return 0;
    if (!passed.value) return rules.value.filter((r) => r.ok).length >= 2 ? 1 : 0;
    let s = 2;
    if (p.length >= 14) s++;
    if (/[^A-Za-z0-9]/.test(p) || p.length >= 18) s++;
    return s;
});
const level = computed(() =>
    [
        { label: 'Muy débil', color: 'bg-danger', text: 'text-danger' },
        { label: 'Débil', color: 'bg-danger', text: 'text-danger' },
        { label: 'Aceptable', color: 'bg-warn', text: 'text-warn' },
        { label: 'Fuerte', color: 'bg-neon', text: 'text-neon' },
        { label: 'Muy fuerte', color: 'bg-neon', text: 'text-neon' },
    ][Math.ceil(score.value)],
);
</script>

<template>
    <div :id="id" class="mt-2.5 space-y-2">
        <div class="flex items-center gap-3">
            <div class="flex flex-1 gap-1" aria-hidden="true">
                <span v-for="n in 4" :key="n" :class="['h-1.5 flex-1 rounded-full transition-colors duration-300', password && n <= Math.ceil(score) ? level.color : 'bg-white/10']" />
            </div>
            <span v-if="password" :class="['w-20 text-right text-xs font-semibold', level.text]" aria-live="polite">{{ level.label }}</span>
        </div>
        <ul :class="['grid gap-1 text-xs sm:grid-cols-2', columns && 'lg:grid-cols-4']">
            <li v-for="r in rules" :key="r.label" :class="['flex items-center gap-1.5 transition-colors', r.ok ? 'text-neon' : 'text-graphite']">
                <svg v-if="r.ok" class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                <span v-else class="mx-[3px] size-2 shrink-0 rounded-full border border-current" aria-hidden="true" />
                <span>{{ r.label }}<span class="sr-only">{{ r.ok ? ': cumplido' : ': pendiente' }}</span></span>
            </li>
        </ul>
    </div>
</template>
