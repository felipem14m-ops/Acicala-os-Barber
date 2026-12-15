<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import EstadoVacio from '@/Components/EstadoVacio.vue';
import Paginacion from '@/Components/Paginacion.vue';
import ModalVenta from '@/Components/ModalVenta.vue';
import { money, relative } from '@/Composables/formato';
import { usePaginacion } from '@/Composables/paginacion';

const props = defineProps({ products: Array, sales: Array, month: Object, today: Object, paymentMethods: Array });

const search = ref('');
const category = ref('');
const categories = computed(() => [...new Set(props.products.map((p) => p.category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es')));
const visible = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.products.filter(
        (p) => (!category.value || p.category === category.value) && (!q || p.name.toLowerCase().includes(q) || p.code?.toLowerCase().includes(q)),
    );
});
const hasStock = computed(() => props.products.some((p) => p.stock));
const stockLabel = (p) => (!p.stock ? 'Agotado' : p.is_low_stock ? `Quedan ${p.stock}` : `${p.stock} disp.`);
const stockClass = (p) => (!p.stock ? 'bg-danger/90 text-white' : p.is_low_stock ? 'bg-warn/90 text-ink' : 'bg-ink/80 text-mint');

const readView = () => {
    try {
        return localStorage.getItem('barber-products-view') === 'table' ? 'table' : 'cards';
    } catch {
        return 'cards';
    }
};
const view = ref(readView());
watch(view, (v) => {
    try {
        localStorage.setItem('barber-products-view', v);
    } catch {
        /* sin almacenamiento */
    }
});
const { page, size, items: pageProducts, total, pages, from, to, sort, sortBy } = usePaginacion(visible, { perPage: 12, sortKey: 'name' });
const columns = [
    { key: 'code', label: 'Código' },
    { key: 'name', label: 'Producto' },
    { key: 'category', label: 'Categoría' },
    { key: 'price', label: 'Precio', right: true },
    { key: 'stock', label: 'Disponibles', right: true },
];

const selling = ref(null);
const saleOpen = ref(false);
const openSale = (product = null) => {
    selling.value = product;
    saleOpen.value = true;
};
</script>

<template>
    <Head title="Productos" />

    <!-- Encabezado: título + acción principal -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="page-title">Venta de productos</h1>
            <p class="mt-1 text-sm text-graphite">Vende al precio del catálogo. El stock se descuenta al registrar.</p>
        </div>
        <BotonApp :disabled="!hasStock" @click="openSale()">+ Registrar venta</BotonApp>
    </div>

    <!-- Resumen compacto en una sola franja -->
    <dl class="card mt-5 grid grid-cols-2 gap-y-4 p-4 sm:grid-cols-4 sm:divide-x sm:divide-white/10 sm:p-5">
        <div class="sm:pr-5">
            <dt class="text-xs tracking-wide text-graphite uppercase">Hoy</dt>
            <dd class="mt-1 text-xl font-bold text-neon">{{ money(today.revenue) }}</dd>
            <dd class="text-xs text-graphite">{{ today.sales }} {{ today.sales === 1 ? 'venta' : 'ventas' }}</dd>
        </div>
        <div class="sm:px-5">
            <dt class="text-xs tracking-wide text-graphite uppercase">Este mes</dt>
            <dd class="mt-1 text-xl font-bold">{{ money(month.revenue) }}</dd>
            <dd class="text-xs text-graphite">{{ month.sales }} {{ month.sales === 1 ? 'venta' : 'ventas' }}</dd>
        </div>
        <div class="sm:px-5">
            <dt class="text-xs tracking-wide text-graphite uppercase">Unidades del mes</dt>
            <dd class="mt-1 text-xl font-bold">{{ month.units }}</dd>
        </div>
        <div class="sm:pl-5">
            <dt class="text-xs tracking-wide text-graphite uppercase">Ticket promedio</dt>
            <dd class="mt-1 text-xl font-bold">{{ money(month.sales ? Math.round(month.revenue / month.sales) : 0) }}</dd>
        </div>
    </dl>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <section aria-label="Catálogo de productos">
            <EstadoVacio v-if="!products.length" title="No hay productos disponibles" text="El administrador aún no ha cargado productos." />
            <template v-else>
                <!-- Herramientas: búsqueda, categorías y vista -->
                <div class="flex flex-col gap-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input v-model="search" type="search" class="input sm:max-w-xs" placeholder="Buscar por nombre o código" aria-label="Buscar producto" />
                        <div class="flex shrink-0 rounded-full border border-white/10 p-1 sm:ml-auto" role="group" aria-label="Vista">
                            <button v-for="v in [{ k: 'cards', l: 'Tarjetas' }, { k: 'table', l: 'Tabla' }]" :key="v.k" type="button" :aria-pressed="view === v.k" :class="['min-h-9 flex-1 rounded-full px-4 text-sm font-semibold transition', view === v.k ? 'bg-neon/15 text-neon' : 'text-muted hover:text-fg']" @click="view = v.k">{{ v.l }}</button>
                        </div>
                    </div>
                    <div v-if="categories.length > 1" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="group" aria-label="Filtrar por categoría">
                        <button
                            v-for="c in ['', ...categories]"
                            :key="c || 'all'"
                            type="button"
                            :aria-pressed="category === c"
                            :class="['min-h-9 shrink-0 rounded-full border px-3.5 text-sm transition', category === c ? 'border-neon bg-neon/15 text-neon' : 'border-white/10 text-muted hover:border-white/25 hover:text-fg']"
                            @click="category = c"
                        >
                            {{ c || 'Todas' }}
                        </button>
                    </div>
                </div>

                <p v-if="!visible.length" class="mt-8 text-center text-sm text-muted">Ningún producto coincide. <button class="link" @click="search = ''; category = ''">Limpiar filtros</button></p>

                <!-- Tarjetas -->
                <ul v-if="view === 'cards'" class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4">
                    <li v-for="p in pageProducts" :key="p.id" class="card group flex flex-col overflow-hidden p-0">
                        <div class="relative aspect-[4/3] overflow-hidden bg-white/[0.03]">
                            <img :src="p.photo_url" :alt="p.name" loading="lazy" :class="['size-full object-cover transition duration-500 group-hover:scale-105', !p.stock && 'grayscale opacity-50']" />
                            <span :class="['absolute top-2 right-2 rounded-full px-2 py-0.5 text-[11px] font-semibold backdrop-blur', stockClass(p)]">{{ stockLabel(p) }}</span>
                        </div>
                        <div class="flex flex-1 flex-col gap-1 p-3 sm:p-4">
                            <p class="truncate text-[11px] text-graphite"><span class="font-mono text-neon/80">{{ p.code }}</span> · {{ p.category }}</p>
                            <p class="line-clamp-2 min-h-[2lh] text-sm leading-snug font-semibold">{{ p.name }}</p>
                            <div class="mt-auto flex items-center justify-between gap-2 pt-2">
                                <span class="text-base font-bold text-neon sm:text-lg">{{ money(p.price) }}</span>
                                <button type="button" class="btn-green min-h-10 px-3 text-sm disabled:opacity-40" :disabled="!p.stock" :aria-label="`Vender ${p.name}`" @click="openSale(p)">Vender</button>
                            </div>
                        </div>
                    </li>
                </ul>

                <!-- Tabla -->
                <div v-else-if="visible.length" class="card mt-4 overflow-x-auto p-0">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-b border-white/10 text-graphite">
                            <tr>
                                <th class="px-4 py-3"><span class="sr-only">Foto</span></th>
                                <th v-for="c in columns" :key="c.key" :aria-sort="sort.key === c.key ? (sort.dir === 'asc' ? 'ascending' : 'descending') : 'none'" :class="['px-4 py-3', c.right && 'text-right']">
                                    <button type="button" class="inline-flex items-center gap-1 font-semibold transition hover:text-fg" @click="sortBy(c.key)">
                                        {{ c.label }}
                                        <span :class="sort.key === c.key ? 'text-neon' : 'opacity-30'" aria-hidden="true">{{ sort.key === c.key && sort.dir === 'desc' ? '↓' : '↑' }}</span>
                                    </button>
                                </th>
                                <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <tr v-for="p in pageProducts" :key="p.id" :class="['transition hover:bg-white/[0.03]', !p.stock && 'opacity-60']">
                                <td class="px-4 py-2"><img :src="p.photo_url" :alt="p.name" loading="lazy" class="size-11 rounded-xl border border-white/10 object-cover" /></td>
                                <td class="px-4 py-2 font-mono text-xs text-neon/80">{{ p.code }}</td>
                                <td class="px-4 py-2 font-semibold">{{ p.name }}</td>
                                <td class="px-4 py-2 text-graphite">{{ p.category }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ money(p.price) }}</td>
                                <td class="px-4 py-2 text-right"><span :class="['rounded-full px-2 py-0.5 text-xs font-semibold', stockClass(p)]">{{ stockLabel(p) }}</span></td>
                                <td class="px-4 py-2 text-right"><button class="link" :disabled="!p.stock" @click="openSale(p)">Vender</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Paginacion v-if="visible.length" v-model:page="page" v-model:size="size" :pages="pages" :total="total" :from="from" :to="to" :sizes="[12, 24, 48]" label="productos" />
            </template>
        </section>

        <!-- Historial: fijo al hacer scroll en escritorio, con alto limitado -->
        <aside class="card p-0 xl:sticky xl:top-24" aria-labelledby="mis-ventas">
            <div class="flex items-baseline justify-between gap-3 border-b border-white/10 px-5 py-4">
                <h2 id="mis-ventas" class="font-bold">Mis ventas del mes</h2>
                <span class="text-sm text-graphite">{{ month.sales }}</span>
            </div>
            <div v-if="!sales.length" class="px-5 py-8 text-center">
                <p class="text-sm text-graphite">Aún no has registrado ventas este mes.</p>
                <button v-if="hasStock" class="link mt-2 text-sm" @click="openSale()">Registrar la primera</button>
            </div>
            <ul v-else class="max-h-[60vh] divide-y divide-white/10 overflow-y-auto px-5 text-sm">
                <li v-for="s in sales" :key="s.id" class="flex items-center justify-between gap-3 py-3">
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{ s.product }}</span>
                        <span class="text-xs text-graphite">{{ s.quantity }} {{ s.quantity === 1 ? 'unidad' : 'unidades' }} · {{ relative(s.date) }}<template v-if="s.payment_method"> · {{ s.payment_method }}</template></span>
                    </span>
                    <strong class="shrink-0 tabular-nums">{{ money(s.total) }}</strong>
                </li>
            </ul>
            <div v-if="sales.length" class="flex items-baseline justify-between border-t border-white/10 px-5 py-4">
                <span class="text-sm text-graphite">Total del mes</span>
                <strong class="text-neon tabular-nums">{{ money(month.revenue) }}</strong>
            </div>
        </aside>
    </div>

    <ModalVenta :show="saleOpen" :products="products" :payment-methods="paymentMethods" :product="selling" :action="route('barber.sales.store')" @close="saleOpen = false" />
</template>
