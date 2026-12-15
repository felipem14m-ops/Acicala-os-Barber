<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import Modal from '@/Components/Modal.vue';
import MoneyInput from '@/Components/MoneyInput.vue';
import { money } from '@/Composables/format';

/**
 * Modal de venta: elige producto y cantidad, calcula el total a pagar
 * y, con el monto recibido, el cambio a devolver.
 */
const props = defineProps({
    show: Boolean,
    products: { type: Array, required: true },
    paymentMethods: { type: Array, default: () => [] },
    product: { type: Object, default: null },
    action: { type: String, required: true },
    extra: { type: Object, default: () => ({}) },
    editablePrice: Boolean,
});
const emit = defineEmits(['close']);

const form = useForm({ product_id: null, quantity: 1, unit_price: null, payment_method_id: null, payment_reference: '', note: '' });
const received = ref(null);

watch(
    () => props.show,
    (open) => {
        if (!open) return;
        form.clearErrors();
        const firstMethod = activeMethods.value[0]?.id ?? null;
        form.defaults({ product_id: props.product?.id ?? null, quantity: 1, unit_price: props.product?.price ?? null, payment_method_id: firstMethod, payment_reference: '', note: '' });
        form.reset();
        received.value = null;
    },
);

const activeMethods = computed(() => props.paymentMethods.filter((m) => m.is_active));
const method = computed(() => activeMethods.value.find((m) => m.id === form.payment_method_id) ?? null);
const isCash = computed(() => !!method.value?.is_cash);
const missingReference = computed(() => !!method.value?.requires_reference && !form.payment_reference.trim());
watch(isCash, (cash) => !cash && (received.value = null));

const sellable = computed(() => props.products.filter((p) => p.is_active && p.stock > 0));
const selected = computed(() => props.products.find((p) => p.id === form.product_id) ?? null);
const unitPrice = computed(() => (props.editablePrice && form.unit_price !== null ? form.unit_price : selected.value?.price ?? 0));
const total = computed(() => unitPrice.value * (form.quantity || 0));
const change = computed(() => (received.value === null ? null : received.value - total.value));
const overStock = computed(() => !!selected.value && form.quantity > selected.value.stock);
const quickAmounts = computed(() => {
    if (!total.value) return [];
    const round = (step) => Math.ceil(total.value / step) * step;
    return [...new Set([total.value, round(10000), round(50000), round(100000)])].slice(0, 4);
});

const pick = (id) => {
    form.product_id = id;
    form.unit_price = props.products.find((p) => p.id === id)?.price ?? null;
};
const step = (n) => (form.quantity = Math.max(1, Math.min(selected.value?.stock ?? 1, (form.quantity || 0) + n)));

const submit = () =>
    form
        .transform((d) => ({ ...d, ...props.extra, unit_price: props.editablePrice ? d.unit_price : undefined }))
        .post(props.action, { preserveScroll: true, onSuccess: () => emit('close') });
</script>

<template>
    <Modal :show="show" title="Registrar venta" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="submit">
            <div v-if="!product">
                <label class="label" for="sale-product">Producto</label>
                <select id="sale-product" :value="form.product_id" class="input" required @change="pick(Number($event.target.value))">
                    <option :value="null" disabled>Elige un producto</option>
                    <option v-for="p in sellable" :key="p.id" :value="p.id">{{ p.code }} · {{ p.name }} — {{ money(p.price) }} ({{ p.stock }} disp.)</option>
                </select>
            </div>
            <p v-if="form.errors.product_id" class="text-sm text-danger">{{ form.errors.product_id }}</p>

            <div v-if="selected" class="flex items-center gap-4 rounded-2xl bg-white/[0.04] p-3">
                <img :src="selected.photo_url" alt="" class="size-14 rounded-xl border border-white/10 object-cover" />
                <div class="min-w-0">
                    <p class="font-mono text-xs text-neon/80">{{ selected.code }}</p>
                    <p class="truncate font-semibold">{{ selected.name }}</p>
                    <p class="text-xs text-graphite">{{ selected.stock }} disponibles</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="sale-qty">Cantidad</label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" class="btn-glass min-h-11 px-3" aria-label="Restar uno" :disabled="form.quantity <= 1" @click="step(-1)">−</button>
                        <input id="sale-qty" v-model.number="form.quantity" type="number" min="1" :max="selected?.stock" class="input text-center" required />
                        <button type="button" class="btn-glass min-h-11 px-3" aria-label="Sumar uno" :disabled="!selected || form.quantity >= selected.stock" @click="step(1)">+</button>
                    </div>
                </div>
                <div>
                    <label class="label" :for="editablePrice ? 'sale-price' : undefined">Precio unitario</label>
                    <MoneyInput v-if="editablePrice" id="sale-price" v-model="form.unit_price" />
                    <p v-else class="input flex items-center opacity-80">{{ money(unitPrice) }}</p>
                </div>
            </div>
            <p v-if="overStock" class="text-sm text-danger">Solo hay {{ selected.stock }} unidades.</p>
            <p v-if="form.errors.quantity" class="text-sm text-danger">{{ form.errors.quantity }}</p>

            <div class="rounded-2xl border border-neon/40 bg-neon/10 p-4">
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-sm text-muted">Total a pagar</span>
                    <span class="font-display text-4xl leading-none text-neon">{{ money(total) }}</span>
                </div>
                <p class="mt-1 text-right text-xs text-graphite">{{ form.quantity || 0 }} × {{ money(unitPrice) }}</p>
            </div>

            <fieldset>
                <legend class="label">Método de pago</legend>
                <p v-if="!activeMethods.length" class="text-sm text-warn">No hay métodos de pago activos. Pide al administrador que active uno.</p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <label
                        v-for="m in activeMethods"
                        :key="m.id"
                        :class="['flex min-h-11 cursor-pointer flex-col justify-center rounded-2xl px-3 py-2 text-sm ring-1 transition', form.payment_method_id === m.id ? 'bg-neon/15 text-mint ring-neon/60' : 'bg-white/[0.05] ring-white/15 hover:ring-white/30']"
                    >
                        <input v-model="form.payment_method_id" type="radio" :value="m.id" class="sr-only" />
                        <span class="font-semibold">{{ m.name }}</span>
                        <span v-if="m.requires_reference" class="text-[11px] text-graphite">Pide referencia</span>
                    </label>
                </div>
                <p v-if="form.errors.payment_method_id" class="mt-1 text-sm text-danger">{{ form.errors.payment_method_id }}</p>
            </fieldset>

            <div v-if="method?.requires_reference">
                <label class="label" for="sale-reference">Referencia / comprobante</label>
                <input id="sale-reference" v-model="form.payment_reference" class="input" maxlength="60" required :placeholder="`N.º de transacción de ${method.name}`" />
                <p v-if="form.errors.payment_reference" class="mt-1 text-sm text-danger">{{ form.errors.payment_reference }}</p>
            </div>

            <div v-if="isCash">
                <label class="label" for="sale-received">Monto recibido</label>
                <MoneyInput id="sale-received" v-model="received" placeholder="¿Con cuánto paga?" />
                <div v-if="quickAmounts.length" class="mt-2 flex flex-wrap gap-2">
                    <button v-for="a in quickAmounts" :key="a" type="button" class="rounded-full border border-white/15 px-3 py-1.5 text-xs transition hover:border-neon hover:text-neon" @click="received = a">
                        {{ a === total ? 'Exacto' : money(a) }}
                    </button>
                </div>
            </div>

            <div
                v-if="isCash && change !== null"
                :class="['flex items-baseline justify-between gap-3 rounded-2xl p-4', change < 0 ? 'bg-danger/15 text-danger' : 'bg-white/[0.06]']"
                aria-live="polite"
            >
                <span class="text-sm">{{ change < 0 ? 'Falta por pagar' : 'Cambio a devolver' }}</span>
                <span class="text-2xl font-bold">{{ money(Math.abs(change)) }}</span>
            </div>

            <div>
                <label class="label" for="sale-note">Nota</label>
                <input id="sale-note" v-model="form.note" class="input" maxlength="300" placeholder="Opcional, ej. nombre del cliente" />
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="emit('close')">Cancelar</AppButton>
                <AppButton type="submit" :loading="form.processing" :disabled="!selected || overStock || !form.quantity || !method || missingReference || (change !== null && change < 0)">Registrar venta</AppButton>
            </div>
        </form>
    </Modal>
</template>
