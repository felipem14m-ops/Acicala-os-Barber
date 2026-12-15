<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import MoneyInput from '@/Components/MoneyInput.vue';
import SaleModal from '@/Components/SaleModal.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';
import { money, relative } from '@/Composables/format';
import { usePagination } from '@/Composables/pagination';

const props = defineProps({ categories: Array, products: Array, movements: Array, reasons: Array, paymentMethods: Array });

const tab = ref('products');
const tabs = [
    { key: 'products', label: 'Productos' },
    { key: 'categories', label: 'Categorías' },
    { key: 'movements', label: 'Movimientos' },
    { key: 'payments', label: 'Métodos de pago' },
];

// ---------- Filtros ----------
const search = ref('');
const categoryFilter = ref('');
const filteredProducts = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.products.filter(
        (p) =>
            (!categoryFilter.value || p.product_category_id === categoryFilter.value) &&
            (!q || p.name.toLowerCase().includes(q) || p.code?.toLowerCase().includes(q)),
    );
});
// ---------- Vista (tarjetas / tabla) y paginación ----------
const readView = () => {
    try {
        return localStorage.getItem('products-view') === 'table' ? 'table' : 'cards';
    } catch {
        return 'cards';
    }
};
const view = ref(readView());
watch(view, (v) => {
    try {
        localStorage.setItem('products-view', v);
    } catch {
        /* sin almacenamiento: solo dura la sesión */
    }
});
const pager = usePagination(filteredProducts, { perPage: 12, sortKey: 'name' });
const { page, size, items: pageProducts, total, pages, from, to, sort, sortBy } = pager;
const columns = [
    { key: 'code', label: 'Código' },
    { key: 'name', label: 'Producto' },
    { key: 'category', label: 'Categoría' },
    { key: 'price', label: 'Precio', right: true },
    { key: 'stock', label: 'Stock', right: true },
];
const ariaSort = (key) => (sort.value.key === key ? (sort.value.dir === 'asc' ? 'ascending' : 'descending') : 'none');

const stats = computed(() => ({
    total: props.products.length,
    units: props.products.reduce((n, p) => n + p.stock, 0),
    value: props.products.reduce((n, p) => n + p.stock * p.price, 0),
    low: props.products.filter((p) => p.is_active && p.is_low_stock).length,
}));
const activeCategories = computed(() => props.categories.filter((c) => c.is_active));

// ---------- Producto ----------
const blankProduct = { product_category_id: '', name: '', description: '', price: 0, cost: null, min_stock: 2, initial_stock: 0, is_active: true, photo: null };
const editingProduct = ref(null);
const productForm = useForm({ ...blankProduct });
const preview = ref(null);
const photoShown = computed(() => preview.value ?? editingProduct.value?.photo_url);

const openProduct = (product = {}) => {
    editingProduct.value = product;
    preview.value = null;
    productForm.clearErrors();
    const { product_category_id, name, description, price, cost, min_stock, is_active } = { ...blankProduct, ...product };
    productForm.defaults({
        ...blankProduct, name, description, price, cost, min_stock, is_active,
        product_category_id: product_category_id || activeCategories.value[0]?.id || '',
    });
    productForm.reset();
};
const pickPhoto = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    productForm.photo = file;
    preview.value = URL.createObjectURL(file);
};
// Con archivos se envía POST + _method=put (multipart no funciona con PUT en PHP).
const saveProduct = () => {
    const opts = { preserveScroll: true, forceFormData: true, onSuccess: () => (editingProduct.value = null) };
    if (editingProduct.value.id) {
        productForm
            .transform(({ initial_stock, photo, ...d }) => ({ ...d, ...(photo ? { photo } : {}), _method: 'put' }))
            .post(route('admin.products.update', editingProduct.value.id), opts);
    } else {
        productForm.transform((d) => d).post(route('admin.products.store'), opts);
    }
};
const toggleProduct = (p) =>
    router.post(route('admin.products.update', p.id), {
        _method: 'put', product_category_id: p.product_category_id, name: p.name, description: p.description,
        price: p.price, cost: p.cost, min_stock: p.min_stock, is_active: !p.is_active,
    }, { preserveScroll: true });

const deleteProduct = (p) => {
    if (confirm(`¿Eliminar ${p.code} · ${p.name}? Su historial de movimientos se conserva en los reportes.`)) {
        router.delete(route('admin.products.destroy', p.id), { preserveScroll: true });
    }
};

// ---------- Categoría ----------
const editingCategory = ref(null);
const categoryForm = useForm({ name: '', description: '', is_active: true });
const openCategory = (category = {}) => {
    editingCategory.value = category;
    categoryForm.clearErrors();
    categoryForm.defaults({ name: '', description: '', is_active: true, ...category });
    categoryForm.reset();
};
const saveCategory = () => {
    const opts = { preserveScroll: true, onSuccess: () => (editingCategory.value = null) };
    editingCategory.value.id
        ? categoryForm.put(route('admin.categories.update', editingCategory.value.id), opts)
        : categoryForm.post(route('admin.categories.store'), opts);
};
const deleteCategory = (c) => {
    if (confirm(`¿Eliminar la categoría "${c.name}"?`)) router.delete(route('admin.categories.destroy', c.id), { preserveScroll: true });
};

// ---------- Métodos de pago ----------
const editingMethod = ref(null);
const blankMethod = { name: '', description: '', is_cash: false, requires_reference: false, is_active: true, sort_order: 0 };
const methodForm = useForm({ ...blankMethod });
const openMethod = (method = null) => {
    editingMethod.value = method ?? {};
    methodForm.clearErrors();
    methodForm.defaults(method ? Object.fromEntries(Object.keys(blankMethod).map((k) => [k, method[k] ?? blankMethod[k]])) : { ...blankMethod, sort_order: props.paymentMethods.length + 1 });
    methodForm.reset();
};
const saveMethod = () => {
    const opts = { preserveScroll: true, onSuccess: () => (editingMethod.value = null) };
    editingMethod.value.id
        ? methodForm.put(route('admin.payment-methods.update', editingMethod.value.id), opts)
        : methodForm.post(route('admin.payment-methods.store'), opts);
};
const toggleMethod = (m) =>
    router.patch(route('admin.payment-methods.toggle', m.id), {}, {
        preserveScroll: true,
        optimistic: (p) => ({ paymentMethods: p.paymentMethods.map((x) => (x.id === m.id ? { ...x, is_active: !x.is_active } : x)) }),
    });
const deleteMethod = (m) => {
    const msg = m.sales_count
        ? `${m.name} tiene ${m.sales_count} ventas: se desactivará para conservar el historial. ¿Continuar?`
        : `¿Eliminar el método de pago "${m.name}"?`;
    if (confirm(msg)) router.delete(route('admin.payment-methods.destroy', m.id), { preserveScroll: true });
};

// ---------- Venta (modal propio con total y cambio) ----------
const saleOpen = ref(false);
const saleProduct = ref(null);
const openSale = (product = null) => {
    saleProduct.value = product;
    saleOpen.value = true;
};

// ---------- Movimiento de inventario (entradas, devoluciones, mermas) ----------
const stockReasons = computed(() => props.reasons.filter((r) => r.value !== 'sale'));
const movementOpen = ref(false);
const movementForm = useForm({ product_id: '', reason: 'purchase', quantity: 1, unit_price: null, note: '' });
const movementProduct = computed(() => props.products.find((p) => p.id === movementForm.product_id));
const movementReason = computed(() => props.reasons.find((r) => r.value === movementForm.reason));
const stockPreview = computed(() => {
    if (!movementProduct.value || !movementForm.quantity) return null;
    const sign = movementReason.value?.type === 'in' ? 1 : -1;
    return movementProduct.value.stock + sign * movementForm.quantity;
});
const openMovement = (product = null, reason = 'purchase') => {
    movementForm.clearErrors();
    movementForm.defaults({ product_id: product?.id ?? '', reason, quantity: 1, unit_price: null, note: '' });
    movementForm.reset();
    movementOpen.value = true;
};
const saveMovement = () => movementForm.post(route('admin.movements.store'), { preserveScroll: true, onSuccess: () => (movementOpen.value = false) });
</script>

<template>
    <Head title="Productos" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Productos e inventario</h1>
        <div class="flex flex-wrap gap-2">
            <AppButton variant="secondary" :disabled="!products.some((p) => p.is_active && p.stock)" @click="openSale()">Registrar venta</AppButton>
            <AppButton variant="secondary" :disabled="!products.length" @click="openMovement()">Entrada / ajuste</AppButton>
            <AppButton v-if="tab === 'categories'" @click="openCategory()">+ Nueva categoría</AppButton>
            <AppButton v-else-if="tab === 'payments'" @click="openMethod()">+ Nuevo método</AppButton>
            <AppButton v-else :disabled="!activeCategories.length" @click="openProduct()">+ Nuevo producto</AppButton>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card border-neon/40! bg-gradient-to-br! from-neon/25 to-forest/30 text-fg">
            <p class="text-sm text-white/60">Valor en stock</p>
            <p class="mt-1 text-2xl font-bold">{{ money(stats.value) }}</p>
        </div>
        <div class="card"><p class="text-sm text-graphite">Productos</p><p class="mt-1 text-2xl font-bold">{{ stats.total }}</p></div>
        <div class="card"><p class="text-sm text-graphite">Unidades</p><p class="mt-1 text-2xl font-bold">{{ stats.units }}</p></div>
        <div :class="['card', stats.low && 'border-danger/50!']">
            <p class="text-sm text-graphite">Stock bajo</p>
            <p :class="['mt-1 text-2xl font-bold', stats.low && 'text-danger']">{{ stats.low }}</p>
        </div>
    </div>

    <div class="mt-6 flex gap-2 overflow-x-auto" role="tablist" aria-label="Secciones de inventario">
        <button
            v-for="t in tabs"
            :key="t.key"
            role="tab"
            :aria-selected="tab === t.key"
            :class="['min-h-11 shrink-0 rounded-full border px-4 text-sm font-semibold transition', tab === t.key ? 'border-neon bg-neon/15 text-neon' : 'border-white/10 text-muted hover:text-fg']"
            @click="tab = t.key"
        >
            {{ t.label }}
        </button>
    </div>

    <!-- ===================== PRODUCTOS ===================== -->
    <section v-if="tab === 'products'" class="mt-5">
        <EmptyState v-if="!categories.length" title="Primero crea una categoría" text="Por ejemplo: Ceras, Minoxidil, Lociones o Relojes.">
            <AppButton @click="tab = 'categories'; openCategory()">+ Nueva categoría</AppButton>
        </EmptyState>
        <EmptyState v-else-if="!products.length" title="Aún no hay productos" text="Registra tu primer producto con foto, precio y stock inicial.">
            <AppButton @click="openProduct()">+ Nuevo producto</AppButton>
        </EmptyState>
        <template v-else>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input v-model="search" type="search" class="input sm:max-w-xs" placeholder="Buscar por nombre o código" aria-label="Buscar producto" />
                <select v-model="categoryFilter" class="input sm:max-w-56" aria-label="Filtrar por categoría">
                    <option value="">Todas las categorías</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <div class="flex shrink-0 rounded-full border border-white/10 p-1 sm:ml-auto" role="group" aria-label="Vista">
                    <button v-for="v in [{ k: 'cards', l: 'Tarjetas' }, { k: 'table', l: 'Tabla' }]" :key="v.k" type="button" :aria-pressed="view === v.k" :class="['min-h-9 flex-1 rounded-full px-4 text-sm font-semibold transition', view === v.k ? 'bg-neon/15 text-neon' : 'text-muted hover:text-fg']" @click="view = v.k">{{ v.l }}</button>
                </div>
            </div>

            <p v-if="!filteredProducts.length" class="mt-6 text-center text-sm text-muted">Ningún producto coincide con la búsqueda.</p>
            <ul v-if="view === 'cards'" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <li v-for="p in pageProducts" :key="p.id" :class="['card flex flex-col gap-3 transition', !p.is_active && 'opacity-60']">
                    <div class="flex gap-4">
                        <img :src="p.photo_url" :alt="p.name" loading="lazy" class="size-20 shrink-0 rounded-2xl border border-white/10 object-cover" />
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-xs text-neon/80">{{ p.code }}</p>
                            <p class="truncate font-semibold">{{ p.name }}</p>
                            <p class="text-sm text-graphite">{{ p.category }}</p>
                            <p class="mt-1 font-bold text-neon">{{ money(p.price) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2 rounded-2xl bg-white/[0.04] px-3 py-2 text-sm">
                        <span>Stock: <strong :class="p.is_low_stock ? 'text-danger' : 'text-fg'">{{ p.stock }}</strong> <span class="text-graphite">/ mín. {{ p.min_stock }}</span></span>
                        <span v-if="p.is_low_stock" class="rounded-full bg-danger/15 px-2 py-0.5 text-xs font-semibold text-danger">Reponer</span>
                    </div>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-3">
                        <ToggleSwitch :model-value="p.is_active" :label="p.is_active ? `Desactivar ${p.name}` : `Activar ${p.name}`" @toggle="toggleProduct(p)" />
                        <div class="flex items-center gap-3 text-sm">
                            <button class="link" :disabled="!p.stock || !p.is_active" @click="openSale(p)">Vender</button>
                            <button class="link" @click="openMovement(p, 'purchase')">Entrada</button>
                            <button class="link" @click="openProduct(p)">Editar</button>
                            <button v-if="!p.stock" class="link text-danger" :aria-label="`Eliminar ${p.name}`" @click="deleteProduct(p)">Eliminar</button>
                        </div>
                    </div>
                </li>
            </ul>

            <div v-else-if="filteredProducts.length" class="card mt-4 overflow-x-auto p-0">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-white/10 text-graphite">
                        <tr>
                            <th class="px-4 py-3"><span class="sr-only">Foto</span></th>
                            <th v-for="c in columns" :key="c.key" :aria-sort="ariaSort(c.key)" :class="['px-4 py-3', c.right && 'text-right']">
                                <button type="button" class="inline-flex items-center gap-1 font-semibold transition hover:text-fg" @click="sortBy(c.key)">
                                    {{ c.label }}
                                    <span :class="sort.key === c.key ? 'text-neon' : 'opacity-30'" aria-hidden="true">{{ sort.key === c.key && sort.dir === 'desc' ? '↓' : '↑' }}</span>
                                </button>
                            </th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <tr v-for="p in pageProducts" :key="p.id" :class="['transition hover:bg-white/[0.03]', !p.is_active && 'opacity-50']">
                            <td class="px-4 py-2"><img :src="p.photo_url" :alt="p.name" loading="lazy" class="size-11 rounded-xl border border-white/10 object-cover" /></td>
                            <td class="px-4 py-2 font-mono text-xs text-neon/80">{{ p.code }}</td>
                            <td class="px-4 py-2 font-semibold">{{ p.name }}</td>
                            <td class="px-4 py-2 text-graphite">{{ p.category }}</td>
                            <td class="px-4 py-2 text-right font-semibold">{{ money(p.price) }}</td>
                            <td class="px-4 py-2 text-right">
                                <strong :class="p.is_low_stock ? 'text-danger' : ''">{{ p.stock }}</strong>
                                <span class="text-graphite"> / {{ p.min_stock }}</span>
                                <span v-if="p.is_low_stock" class="ml-1.5 rounded-full bg-danger/15 px-2 py-0.5 text-xs font-semibold text-danger">Reponer</span>
                            </td>
                            <td class="px-4 py-2"><ToggleSwitch :model-value="p.is_active" :label="p.is_active ? `Desactivar ${p.name}` : `Activar ${p.name}`" @toggle="toggleProduct(p)" /></td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                <button class="link mr-3" :disabled="!p.stock || !p.is_active" @click="openSale(p)">Vender</button>
                                <button class="link mr-3" @click="openMovement(p, 'purchase')">Entrada</button>
                                <button class="link" @click="openProduct(p)">Editar</button>
                                <button v-if="!p.stock" class="link ml-3 text-danger" :aria-label="`Eliminar ${p.name}`" @click="deleteProduct(p)">Eliminar</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination v-if="filteredProducts.length" v-model:page="page" v-model:size="size" :pages="pages" :total="total" :from="from" :to="to" :sizes="[12, 24, 48]" label="productos" />
        </template>
    </section>

    <!-- ===================== CATEGORÍAS ===================== -->
    <section v-else-if="tab === 'categories'" class="mt-5">
        <EmptyState v-if="!categories.length" title="Sin categorías" text="Crea categorías como Ceras, Minoxidil, Lociones o Relojes.">
            <AppButton @click="openCategory()">+ Nueva categoría</AppButton>
        </EmptyState>
        <ul v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="c in categories" :key="c.id" :class="['card flex flex-col gap-2', !c.is_active && 'opacity-60']">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-semibold">{{ c.name }}</p>
                    <span class="shrink-0 rounded-full bg-neon/10 px-2.5 py-0.5 text-xs font-semibold text-neon">{{ c.products_count }} {{ c.products_count === 1 ? 'producto' : 'productos' }}</span>
                </div>
                <p class="flex-1 text-sm text-graphite">{{ c.description || 'Sin descripción' }}</p>
                <div class="flex items-center justify-end gap-3 border-t border-white/10 pt-3 text-sm">
                    <button v-if="!c.products_count" class="link text-danger" @click="deleteCategory(c)">Eliminar</button>
                    <button class="link" @click="categoryFilter = c.id; tab = 'products'">Ver productos</button>
                    <button class="link" @click="openCategory(c)">Editar</button>
                </div>
            </li>
        </ul>
    </section>

    <!-- ===================== MOVIMIENTOS ===================== -->
    <section v-else-if="tab === 'movements'" class="mt-5">
        <EmptyState v-if="!movements.length" title="Sin movimientos" text="Las ventas, compras y ajustes de stock aparecerán aquí." />
        <template v-else>
            <ul class="space-y-3 md:hidden">
                <li v-for="m in movements" :key="m.id" class="card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ m.product }}</p>
                            <p class="text-sm text-graphite">{{ m.reason }} · {{ relative(m.date) }}<span v-if="m.user"> · {{ m.user }}</span></p>
                        </div>
                        <span :class="['shrink-0 font-bold', m.type === 'in' ? 'text-neon' : 'text-danger']">{{ m.type === 'in' ? '+' : '−' }}{{ m.quantity }}</span>
                    </div>
                    <p class="mt-2 text-sm text-muted">Stock final: {{ m.stock_after }}<span v-if="m.unit_price"> · {{ money(m.unit_price * m.quantity) }}</span><span v-if="m.payment_method"> · {{ m.payment_method }}<template v-if="m.payment_reference"> ({{ m.payment_reference }})</template></span></p>
                </li>
            </ul>
            <div class="card hidden overflow-x-auto p-0 md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-white/10 text-graphite">
                        <tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Producto</th><th class="px-5 py-3">Tipo</th><th class="px-5 py-3">Motivo</th><th class="px-5 py-3 text-right">Cant.</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3">Pago</th><th class="px-5 py-3 text-right">Stock final</th><th class="px-5 py-3">Por</th></tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <tr v-for="m in movements" :key="m.id">
                            <td class="px-5 py-3 whitespace-nowrap text-graphite">{{ relative(m.date) }}</td>
                            <td class="px-5 py-3"><p class="font-semibold">{{ m.product }}</p><p v-if="m.note" class="text-graphite">{{ m.note }}</p></td>
                            <td class="px-5 py-3"><span :class="['rounded-full px-2.5 py-0.5 text-xs font-semibold', m.type === 'in' ? 'bg-neon/15 text-neon' : 'bg-danger/15 text-danger']">{{ m.type_label }}</span></td>
                            <td class="px-5 py-3">{{ m.reason }}</td>
                            <td :class="['px-5 py-3 text-right font-semibold', m.type === 'in' ? 'text-neon' : 'text-danger']">{{ m.type === 'in' ? '+' : '−' }}{{ m.quantity }}</td>
                            <td class="px-5 py-3 text-right">{{ m.unit_price ? money(m.unit_price * m.quantity) : '—' }}</td>
                            <td class="px-5 py-3">
                                <template v-if="m.payment_method">
                                    <p>{{ m.payment_method }}</p>
                                    <p v-if="m.payment_reference" class="font-mono text-xs text-graphite">{{ m.payment_reference }}</p>
                                </template>
                                <span v-else class="text-graphite">—</span>
                            </td>
                            <td class="px-5 py-3 text-right">{{ m.stock_after }}</td>
                            <td class="px-5 py-3 text-graphite">{{ m.user || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </section>

    <!-- ===================== MÉTODOS DE PAGO ===================== -->
    <section v-else class="mt-5">
        <EmptyState v-if="!paymentMethods.length" title="Sin métodos de pago" text="Crea métodos como Efectivo, Nequi, Daviplata o Tarjeta.">
            <AppButton @click="openMethod()">+ Nuevo método</AppButton>
        </EmptyState>
        <ul v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="m in paymentMethods" :key="m.id" :class="['card flex flex-col gap-3 transition', !m.is_active && 'opacity-60']">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold">{{ m.name }}</p>
                        <p class="text-sm text-graphite">{{ m.description || 'Sin descripción' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap justify-end gap-1">
                        <span v-if="m.is_cash" class="rounded-full bg-neon/10 px-2.5 py-0.5 text-xs font-semibold text-neon">Calcula cambio</span>
                        <span v-if="m.requires_reference" class="rounded-full bg-white/[0.08] px-2.5 py-0.5 text-xs font-semibold text-fg/80">Pide referencia</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 rounded-2xl bg-white/[0.04] px-3 py-2 text-sm">
                    <span>Ventas: <strong>{{ m.sales_count }}</strong></span>
                    <span class="text-right">Total: <strong class="text-neon">{{ money(m.sales_total ?? 0) }}</strong></span>
                </div>
                <p v-if="m.updated_by || m.created_by" class="text-xs text-graphite">
                    {{ m.updated_by ? `Última edición: ${m.updated_by}` : `Creado por ${m.created_by}` }}<span v-if="m.updated_at"> · {{ relative(m.updated_at) }}</span>
                </p>
                <div class="mt-auto flex items-center justify-between gap-2 border-t border-white/10 pt-3 text-sm">
                    <ToggleSwitch :model-value="m.is_active" :label="m.is_active ? `Desactivar ${m.name}` : `Activar ${m.name}`" @toggle="toggleMethod(m)" />
                    <div class="flex items-center gap-3">
                        <button class="link" @click="openMethod(m)">Editar</button>
                        <button class="link text-danger" :aria-label="`Eliminar ${m.name}`" @click="deleteMethod(m)">{{ m.sales_count ? 'Retirar' : 'Eliminar' }}</button>
                    </div>
                </div>
            </li>
        </ul>
    </section>

    <!-- Modal método de pago -->
    <Modal :show="!!editingMethod" :title="editingMethod?.id ? 'Editar método de pago' : 'Nuevo método de pago'" @close="editingMethod = null">
        <form class="space-y-4" @submit.prevent="saveMethod">
            <div>
                <label class="label" for="pm-name">Nombre</label>
                <input id="pm-name" v-model="methodForm.name" class="input" required maxlength="60" placeholder="Ej. Nequi" />
                <p v-if="methodForm.errors.name" class="mt-1 text-sm text-danger">{{ methodForm.errors.name }}</p>
            </div>
            <div>
                <label class="label" for="pm-desc">Descripción</label>
                <input id="pm-desc" v-model="methodForm.description" class="input" maxlength="200" placeholder="Opcional" />
            </div>
            <div>
                <label class="label" for="pm-order">Orden en el punto de venta</label>
                <input id="pm-order" v-model.number="methodForm.sort_order" type="number" min="0" max="999" class="input sm:max-w-32" />
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="methodForm.is_cash" type="checkbox" class="size-5 rounded" /> Es efectivo (pide monto recibido y calcula el cambio)</label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="methodForm.requires_reference" type="checkbox" class="size-5 rounded" /> Exige número de referencia o comprobante</label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="methodForm.is_active" type="checkbox" class="size-5 rounded" /> Activo (disponible al vender)</label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="editingMethod = null">Cancelar</AppButton>
                <AppButton type="submit" :loading="methodForm.processing">Guardar</AppButton>
            </div>
        </form>
    </Modal>

    <!-- Modal producto -->
    <Modal :show="!!editingProduct" :title="editingProduct?.id ? `Editar ${editingProduct.code}` : 'Nuevo producto'" max-width="max-w-2xl" @close="editingProduct = null">
        <form class="max-h-[75vh] space-y-4 overflow-y-auto pr-1" @submit.prevent="saveProduct">
            <div class="flex flex-wrap items-center gap-4">
                <img v-if="photoShown" :src="photoShown" alt="Vista previa" class="size-20 rounded-2xl border border-white/10 object-cover" />
                <span v-else class="grid size-20 place-items-center rounded-2xl border border-dashed border-white/20 text-xs text-graphite">Sin foto</span>
                <label class="btn-green cursor-pointer">
                    {{ photoShown ? 'Cambiar foto' : 'Subir foto' }}
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickPhoto" />
                </label>
                <p class="w-full text-xs text-graphite">Obligatoria. JPG, PNG o WebP, mínimo 200×200 px.<span v-if="!editingProduct?.id"> El código se asigna automáticamente al guardar.</span></p>
                <p v-if="productForm.errors.photo" class="w-full text-sm text-danger">{{ productForm.errors.photo }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="p-name">Nombre</label>
                    <input id="p-name" v-model="productForm.name" class="input" required maxlength="120" />
                    <p v-if="productForm.errors.name" class="mt-1 text-sm text-danger">{{ productForm.errors.name }}</p>
                </div>
                <div>
                    <label class="label" for="p-cat">Categoría</label>
                    <select id="p-cat" v-model="productForm.product_category_id" class="input" required>
                        <option v-for="c in categories" :key="c.id" :value="c.id" :disabled="!c.is_active">{{ c.name }}</option>
                    </select>
                    <p v-if="productForm.errors.product_category_id" class="mt-1 text-sm text-danger">{{ productForm.errors.product_category_id }}</p>
                </div>
            </div>
            <div>
                <label class="label" for="p-desc">Descripción</label>
                <textarea id="p-desc" v-model="productForm.description" rows="2" class="input" maxlength="500" />
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div>
                    <label class="label" for="p-price">Precio venta</label>
                    <MoneyInput id="p-price" v-model="productForm.price" required />
                    <p v-if="productForm.errors.price" class="mt-1 text-sm text-danger">{{ productForm.errors.price }}</p>
                </div>
                <div>
                    <label class="label" for="p-cost">Costo</label>
                    <MoneyInput id="p-cost" v-model="productForm.cost" placeholder="Opcional" />
                </div>
                <div>
                    <label class="label" for="p-min">Stock mínimo</label>
                    <input id="p-min" v-model.number="productForm.min_stock" type="number" min="0" class="input" required />
                </div>
                <div v-if="!editingProduct?.id">
                    <label class="label" for="p-init">Stock inicial</label>
                    <input id="p-init" v-model.number="productForm.initial_stock" type="number" min="0" class="input" required />
                    <p v-if="productForm.errors.initial_stock" class="mt-1 text-sm text-danger">{{ productForm.errors.initial_stock }}</p>
                </div>
                <div v-else>
                    <span class="label">Stock actual</span>
                    <p class="input flex items-center opacity-70">{{ editingProduct.stock }}</p>
                </div>
            </div>
            <p v-if="editingProduct?.id" class="text-xs text-graphite">El stock solo cambia registrando movimientos (venta, entrada, merma), así queda trazado en el historial.</p>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="productForm.is_active" type="checkbox" class="size-5 rounded text-barber" /> Producto activo</label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="editingProduct = null">Cancelar</AppButton>
                <AppButton type="submit" :loading="productForm.processing">Guardar</AppButton>
            </div>
        </form>
    </Modal>

    <!-- Modal categoría -->
    <Modal :show="!!editingCategory" :title="editingCategory?.id ? 'Editar categoría' : 'Nueva categoría'" @close="editingCategory = null">
        <form class="space-y-4" @submit.prevent="saveCategory">
            <div>
                <label class="label" for="c-name">Nombre</label>
                <input id="c-name" v-model="categoryForm.name" class="input" required maxlength="80" placeholder="Ej. Ceras para pelo" />
                <p v-if="categoryForm.errors.name" class="mt-1 text-sm text-danger">{{ categoryForm.errors.name }}</p>
            </div>
            <div>
                <label class="label" for="c-desc">Descripción</label>
                <textarea id="c-desc" v-model="categoryForm.description" rows="2" class="input" maxlength="300" />
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="categoryForm.is_active" type="checkbox" class="size-5 rounded text-barber" /> Categoría activa</label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="editingCategory = null">Cancelar</AppButton>
                <AppButton type="submit" :loading="categoryForm.processing">Guardar</AppButton>
            </div>
        </form>
    </Modal>

    <SaleModal :show="saleOpen" :products="products" :payment-methods="paymentMethods" :product="saleProduct" :action="route('admin.movements.store')" :extra="{ reason: 'sale' }" editable-price @close="saleOpen = false" />

    <!-- Modal movimiento -->
    <Modal :show="movementOpen" title="Entrada o ajuste de inventario" @close="movementOpen = false">
        <form class="space-y-4" @submit.prevent="saveMovement">
            <div>
                <label class="label" for="m-prod">Producto</label>
                <select id="m-prod" v-model="movementForm.product_id" class="input" required>
                    <option value="" disabled>Elige un producto</option>
                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.code }} · {{ p.name }} (stock {{ p.stock }})</option>
                </select>
                <p v-if="movementForm.errors.product_id" class="mt-1 text-sm text-danger">{{ movementForm.errors.product_id }}</p>
            </div>
            <fieldset>
                <legend class="label">Motivo</legend>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="r in stockReasons"
                        :key="r.value"
                        type="button"
                        :aria-pressed="movementForm.reason === r.value"
                        :class="['min-h-11 rounded-2xl border px-3 py-2 text-left text-sm transition', movementForm.reason === r.value ? (r.type === 'in' ? 'border-neon bg-neon/15' : 'border-danger bg-danger/15') : 'border-white/10 hover:border-white/25']"
                        @click="movementForm.reason = r.value"
                    >
                        <span class="block font-semibold">{{ r.label }}</span>
                        <span :class="['text-xs', r.type === 'in' ? 'text-neon' : 'text-danger']">{{ r.type === 'in' ? 'Entrada (+)' : 'Salida (−)' }}</span>
                    </button>
                </div>
            </fieldset>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="m-qty">Cantidad</label>
                    <input id="m-qty" v-model.number="movementForm.quantity" type="number" min="1" class="input" required />
                    <p v-if="movementForm.errors.quantity" class="mt-1 text-sm text-danger">{{ movementForm.errors.quantity }}</p>
                </div>
                <div>
                    <label class="label" for="m-price">Precio unitario</label>
                    <MoneyInput id="m-price" v-model="movementForm.unit_price" placeholder="Opcional" />
                </div>
            </div>
            <div>
                <label class="label" for="m-note">Nota</label>
                <input id="m-note" v-model="movementForm.note" class="input" maxlength="300" placeholder="Opcional" />
            </div>
            <p v-if="stockPreview !== null" :class="['rounded-2xl px-4 py-3 text-sm', stockPreview < 0 ? 'bg-danger/15 text-danger' : 'bg-white/[0.04] text-muted']">
                Stock: {{ movementProduct.stock }} → <strong>{{ stockPreview }}</strong>
                <span v-if="stockPreview < 0"> · no hay suficientes unidades</span>
                <span v-else-if="movementForm.unit_price"> · Monto {{ money(movementForm.unit_price * movementForm.quantity) }}</span>
            </p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="movementOpen = false">Cancelar</AppButton>
                <AppButton type="submit" :loading="movementForm.processing" :disabled="stockPreview !== null && stockPreview < 0">Registrar</AppButton>
            </div>
        </form>
    </Modal>
</template>
