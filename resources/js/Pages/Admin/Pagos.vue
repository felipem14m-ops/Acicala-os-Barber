<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import BotonApp from '@/Components/BotonApp.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import { money, shortDate, todayISO } from '@/Composables/formato';

/** Pagos a barberos: comisión, pendiente por pagar, registrar pagos e historial. */
const props = defineProps({ filters: Object, barbers: Array, history: Array, methods: Array, totals: Object });

const monthLabel = (ym) => new Intl.DateTimeFormat('es-CO', { month: 'long', year: 'numeric' }).format(new Date(`${ym}-15T12:00:00`));
const shiftMonth = (ym, n) => {
    const d = new Date(`${ym}-15T12:00:00`);
    d.setMonth(d.getMonth() + n);
    return d.toISOString().slice(0, 7);
};
const isCurrentMonth = computed(() => props.filters.month === todayISO().slice(0, 7));
const go = (params) => router.get(route('admin.payments.index'), { ...props.filters, ...params }, { preserveScroll: true, preserveState: true });

// --- Comisión (edición en línea) ---
const editing = ref(null);
const rate = ref(50);
const startEdit = (b) => {
    editing.value = b.id;
    rate.value = b.porcentaje_comision;
};
const saveRate = (b) =>
    router.patch(route('admin.barbers.commission', b.id), { porcentaje_comision: Number(rate.value) }, {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });

// --- Registrar pago ---
const paying = ref(null);
const form = useForm({ barbero_id: null, until: todayISO(), method: 'efectivo', reference: '', notes: '' });
const openPay = (b) => {
    paying.value = b;
    form.reset();
    form.clearErrors();
    form.barbero_id = b.id;
    form.until = todayISO();
};
const pay = () => form.post(route('admin.payments.store'), { preserveScroll: true, onSuccess: () => (paying.value = null) });

// --- Anular ---
const toVoid = ref(null);
const voiding = ref(false);
const voidPayout = () =>
    router.delete(route('admin.payments.destroy', toVoid.value.id), {
        preserveScroll: true,
        onStart: () => (voiding.value = true),
        onFinish: () => (voiding.value = false),
        onSuccess: () => (toVoid.value = null),
    });

const dateOnly = (iso) => shortDate(`${iso}T12:00:00`);
</script>

<template>
    <Head title="Pagos a barberos" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="overline-label">Administración</p>
            <h1 class="page-title">Pagos a barberos</h1>
            <p class="mt-1 text-sm text-muted">Define el % de cada barbero, mira lo que se le debe y registra cada pago.</p>
        </div>
        <div class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] p-1">
            <button class="grid size-11 place-items-center rounded-full text-muted hover:bg-white/10 hover:text-fg" aria-label="Mes anterior" @click="go({ month: shiftMonth(filters.month, -1) })">‹</button>
            <span class="inline-block min-w-36 text-center text-sm font-semibold first-letter:uppercase">{{ monthLabel(filters.month) }}</span>
            <button class="grid size-11 place-items-center rounded-full text-muted hover:bg-white/10 hover:text-fg disabled:opacity-30" :disabled="isCurrentMonth" aria-label="Mes siguiente" @click="go({ month: shiftMonth(filters.month, 1) })">›</button>
        </div>
    </div>

    <!-- Totales -->
    <section class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card">
            <p class="text-sm text-graphite">Cobrado en el mes</p>
            <p class="mt-1 text-2xl font-bold">{{ money(totals.month.gross) }}</p>
            <p class="text-xs text-graphite">{{ totals.month.cuts }} cortes atendidos</p>
        </div>
        <div class="card">
            <p class="text-sm text-graphite">Ganancia barbería</p>
            <p class="mt-1 text-2xl font-bold text-[#7dd3fc]">{{ money(totals.month.monto_barberia) }}</p>
            <p class="text-xs text-graphite">Lo que queda para el negocio</p>
        </div>
        <div class="card">
            <p class="text-sm text-graphite">Pagado a barberos</p>
            <p class="mt-1 text-2xl font-bold text-neon">{{ money(totals.paid_month) }}</p>
            <p class="text-xs text-graphite">Pagos registrados en el mes</p>
        </div>
        <div class="card border-warn/30!">
            <p class="text-sm text-graphite">Pendiente por pagar</p>
            <p class="mt-1 text-2xl font-bold text-warn">{{ money(totals.pending.monto_barbero) }}</p>
            <p class="text-xs text-graphite">{{ totals.pending.count }} cortes sin liquidar</p>
        </div>
    </section>

    <!-- Barberos -->
    <h2 class="mt-8 mb-3 font-display text-2xl tracking-wide uppercase">Barberos</h2>
    <EstadoVacio v-if="!barbers.length" title="No hay barberos activos" />
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article v-for="b in barbers" :key="b.id" class="card flex flex-col gap-4">
            <div class="flex items-center gap-3">
                <Avatar :src="b.photo_url" :name="b.name" size="size-12 text-base" rounded="rounded-2xl" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-fg/95">{{ b.name }}</p>
                    <p class="text-xs text-muted">{{ b.last_paid_at ? `Último pago: ${shortDate(b.last_paid_at)}` : 'Aún sin pagos registrados' }}</p>
                </div>
            </div>

            <!-- Comisión -->
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs tracking-wide text-muted uppercase">Comisión</p>
                    <button v-if="editing !== b.id" class="tap text-xs font-semibold text-mint hover:underline" @click="startEdit(b)">Cambiar</button>
                </div>
                <template v-if="editing === b.id">
                    <div class="mt-2 flex items-center gap-3">
                        <input v-model.number="rate" type="range" min="0" max="100" step="5" class="flex-1 accent-[#22e36b]" :aria-label="`Porcentaje para ${b.name}`" />
                        <input v-model.number="rate" type="number" min="0" max="100" class="input w-20 !py-1.5 text-center" />
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ rate }}% barbero · {{ 100 - rate }}% barbería. Se aplica a los cortes aún no pagados y a los próximos.</p>
                    <div class="mt-2 flex justify-end gap-2">
                        <button class="btn-ghost !px-3 !py-1.5 text-xs" @click="editing = null">Cancelar</button>
                        <button class="btn-green !px-3 !py-1.5 text-xs" @click="saveRate(b)">Guardar</button>
                    </div>
                </template>
                <template v-else>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-[#7dd3fc]/40">
                        <div class="h-full rounded-full bg-gradient-to-r from-jade to-neon" :style="{ width: `${b.porcentaje_comision}%` }" />
                    </div>
                    <p class="mt-1.5 text-sm"><strong class="text-neon">{{ b.porcentaje_comision }}%</strong> <span class="text-muted">barbero ·</span> <strong class="text-[#7dd3fc]">{{ 100 - b.porcentaje_comision }}%</strong> <span class="text-muted">barbería</span></p>
                </template>
            </div>

            <!-- Mes / pendiente -->
            <dl class="grid grid-cols-2 gap-2 text-sm">
                <div>
                    <dt class="text-xs text-muted">Ganó en el mes</dt>
                    <dd class="font-semibold text-fg/90">{{ money(b.month.monto_barbero) }}</dd>
                    <dd class="text-xs text-soft">{{ b.month.cuts }} cortes · {{ money(b.month.gross) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Pendiente por pagar</dt>
                    <dd :class="['font-bold', b.pending.monto_barbero ? 'text-warn' : 'text-fg/60']">{{ money(b.pending.monto_barbero) }}</dd>
                    <dd class="text-xs text-soft">{{ b.pending.count }} cortes<span v-if="b.pending.oldest"> desde {{ dateOnly(b.pending.oldest) }}</span></dd>
                </div>
            </dl>

            <button class="btn-green mt-auto w-full" :disabled="!b.pending.count" :class="!b.pending.count && 'pointer-events-none opacity-40'" @click="openPay(b)">
                {{ b.pending.count ? `Registrar pago de ${money(b.pending.monto_barbero)}` : 'Al día' }}
            </button>
        </article>
    </div>

    <!-- Historial -->
    <section class="card mt-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold">Pagos de {{ monthLabel(filters.month) }}</h2>
            <select :value="filters.barbero_id ?? ''" class="input w-auto !py-2 text-sm" aria-label="Filtrar por barbero" @change="go({ barbero_id: $event.target.value || undefined })">
                <option value="">Todos los barberos</option>
                <option v-for="b in barbers" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
        </div>
        <EstadoVacio v-if="!history.length" class="mt-4" title="Sin pagos registrados en este mes" />

        <!-- Móvil: tarjetas -->
        <ul v-if="history.length" class="mt-4 space-y-3 md:hidden">
            <li v-for="p in history" :key="p.id" class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ p.barber }}</p>
                        <p class="text-xs text-muted">{{ shortDate(p.pagado_en) }} · {{ p.method_label }}<span v-if="p.reference"> · {{ p.reference }}</span></p>
                    </div>
                    <p class="text-lg font-bold text-neon">{{ money(p.monto_barbero) }}</p>
                </div>
                <p class="mt-2 text-xs text-muted">{{ p.total_citas }} cortes del {{ dateOnly(p.periodo_desde) }} al {{ dateOnly(p.periodo_hasta) }} · Barbería {{ money(p.monto_barberia) }}</p>
                <button class="mt-2 text-xs font-semibold text-danger hover:underline" @click="toVoid = p">Anular pago</button>
            </li>
        </ul>

        <!-- Escritorio: tabla -->
        <div v-if="history.length" class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full text-sm">
                <thead class="text-left text-xs tracking-wide text-graphite uppercase">
                    <tr class="border-b border-white/10">
                        <th class="py-2 pr-3">Fecha</th>
                        <th class="py-2 pr-3">Barbero</th>
                        <th class="py-2 pr-3">Cortes</th>
                        <th class="py-2 pr-3 text-right">Cobrado</th>
                        <th class="py-2 pr-3 text-right">Al barbero</th>
                        <th class="py-2 pr-3 text-right">Barbería</th>
                        <th class="py-2 pr-3">Método</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <tr v-for="p in history" :key="p.id">
                        <td class="py-3 pr-3 whitespace-nowrap">{{ shortDate(p.pagado_en) }}</td>
                        <td class="py-3 pr-3 font-medium">{{ p.barber }}</td>
                        <td class="py-3 pr-3 text-muted">{{ p.total_citas }} · {{ dateOnly(p.periodo_desde) }} – {{ dateOnly(p.periodo_hasta) }}</td>
                        <td class="py-3 pr-3 text-right">{{ money(p.gross) }}</td>
                        <td class="py-3 pr-3 text-right font-bold text-neon">{{ money(p.monto_barbero) }}</td>
                        <td class="py-3 pr-3 text-right text-[#7dd3fc]">{{ money(p.monto_barberia) }}</td>
                        <td class="py-3 pr-3">{{ p.method_label }}<span v-if="p.reference" class="block text-xs text-muted">{{ p.reference }}</span></td>
                        <td class="py-3 text-right"><button class="rounded-full px-3 py-1 text-xs font-semibold text-danger ring-1 ring-danger/30 hover:bg-danger/10" @click="toVoid = p">Anular</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal registrar pago -->
    <Modal :show="!!paying" title="Registrar pago" @close="paying = null">
        <form v-if="paying" class="space-y-4" @submit.prevent="pay">
            <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.04] p-3">
                <Avatar :src="paying.photo_url" :name="paying.name" size="size-11 text-sm" rounded="rounded-xl" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ paying.name }}</p>
                    <p class="text-xs text-muted">{{ paying.pending.count }} cortes · cobrado {{ money(paying.pending.gross) }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-muted">A pagar</p>
                    <p class="text-xl font-bold text-neon">{{ money(paying.pending.monto_barbero) }}</p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="until">Cortes hasta el</label>
                    <input id="until" v-model="form.until" type="date" class="input" :max="todayISO()" required />
                    <p class="mt-1 text-xs text-muted">Incluye los cortes atendidos sin pagar hasta esa fecha.</p>
                    <p v-if="form.errors.until" class="mt-1 text-sm text-danger">{{ form.errors.until }}</p>
                </div>
                <div>
                    <label class="label" for="method">Método de pago</label>
                    <select id="method" v-model="form.method" class="input">
                        <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label" for="reference">Referencia (opcional)</label>
                <input id="reference" v-model="form.reference" class="input" maxlength="100" placeholder="N.º de transferencia o comprobante" />
            </div>
            <div>
                <label class="label" for="notes">Notas (opcional)</label>
                <textarea id="notes" v-model="form.notes" rows="2" maxlength="500" class="input" />
            </div>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" class="btn-ghost" @click="paying = null">Cancelar</button>
                <BotonApp type="submit" :loading="form.processing">Confirmar pago</BotonApp>
            </div>
        </form>
    </Modal>

    <!-- Modal anular -->
    <Modal :show="!!toVoid" title="Anular pago" @close="toVoid = null">
        <template v-if="toVoid">
            <p class="text-fg/85">¿Anular el pago de <strong>{{ money(toVoid.monto_barbero) }}</strong> a <strong>{{ toVoid.barber }}</strong>?</p>
            <p class="mt-2 text-sm text-muted">Sus {{ toVoid.total_citas }} cortes volverán a quedar pendientes por pagar. Úsalo si el pago se registró por error.</p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button class="btn-ghost" @click="toVoid = null">Cancelar</button>
                <BotonApp variant="danger-ghost" class="ring-1 ring-danger/40" :loading="voiding" @click="voidPayout">Sí, anular</BotonApp>
            </div>
        </template>
    </Modal>
</template>
