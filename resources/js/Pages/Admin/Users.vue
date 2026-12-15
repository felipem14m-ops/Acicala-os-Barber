<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';
import { useToast } from '@/Composables/useToast';
import { shortDate } from '@/Composables/format';

const props = defineProps({ users: Object, filters: Object, counts: Object, roles: Array });
const toast = useToast();

// --- Filtros (búsqueda con espera para no consultar en cada tecla) ---
const q = ref(props.filters.q);
const role = ref(props.filters.role);
const status = ref(props.filters.status);
const perPage = ref(props.filters.per_page ?? 12);
const loading = ref(false);
const reload = (page = 1) =>
    router.get(route('admin.users.index'), {
        q: q.value || undefined,
        role: role.value || undefined,
        status: status.value || undefined,
        per_page: perPage.value === 12 ? undefined : perPage.value,
        page: page > 1 ? page : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['users', 'filters'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
let timer;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(() => reload(), 300);
});
watch([role, status, perPage], () => reload());

// --- Paginación del servidor (mismo componente que productos) ---
const currentPage = computed({
    get: () => props.users.current_page,
    set: (page) => reload(page),
});

// --- Vista: tarjetas de perfil o tabla (se recuerda por navegador) ---
const readView = () => {
    try {
        return localStorage.getItem('users-view') === 'table' ? 'table' : 'cards';
    } catch {
        return 'cards';
    }
};
const view = ref(readView());
watch(view, (v) => {
    try {
        localStorage.setItem('users-view', v);
    } catch {
        /* almacenamiento no disponible */
    }
});

const total = (r) => (r ? props.counts[r] ?? 0 : Object.values(props.counts).reduce((s, n) => s + n, 0));
// Plural en español: «Administrador» → «Administradores», «Cliente» → «Clientes».
const plural = (w) => (/[aeiouáéó]$/i.test(w) ? `${w}s` : `${w}es`);
const roleTabs = [{ value: '', label: 'Todos' }, ...props.roles.map((r) => ({ value: r.value, label: plural(r.label) }))];
const roleStyle = { admin: 'bg-neon/15 text-mint', barber: 'bg-steel-light text-mint', client: 'bg-cream-dark text-fg' };

// --- Crear / editar ---
const editing = ref(null);
const blank = { name: '', email: '', phone: '', role: 'client', is_active: true, password: '' };
const form = useForm({ ...blank });
const open = (user = null) => {
    editing.value = user ?? {};
    form.clearErrors();
    form.defaults(user ? { name: user.name, email: user.email, phone: user.phone ?? '', role: user.role, is_active: user.is_active, password: '' } : { ...blank });
    form.reset();
};
const close = () => (editing.value = null);
const save = () => {
    const opts = { preserveScroll: true, onSuccess: close };
    editing.value.id ? form.put(route('admin.users.update', editing.value.id), opts) : form.post(route('admin.users.store'), opts);
};

// --- Activar / desactivar (optimista: el interruptor cambia al instante) ---
const toConfirm = ref(null);
const toggle = (user) => {
    toConfirm.value = null;
    router.patch(route('admin.users.toggle', user.id), {}, {
        preserveScroll: true,
        optimistic: (p) => ({ users: { ...p.users, data: p.users.data.map((u) => (u.id === user.id ? { ...u, is_active: !u.is_active } : u)) } }),
        onError: () => toast.error('No se pudo cambiar el estado.'),
    });
};
const askToggle = (user) => (user.is_active ? (toConfirm.value = user) : toggle(user));

// --- Eliminar (con confirmación; el servidor impide borrar cuentas con historial) ---
const toDelete = ref(null);
const deleting = ref(false);
const destroy = () => {
    const user = toDelete.value;
    router.delete(route('admin.users.destroy', user.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            toDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Usuarios" />

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Usuarios</h1>
            <p class="mt-1 text-sm text-graphite">{{ total('') }} usuarios en el sistema.</p>
        </div>
        <AppButton @click="open()">+ Nuevo usuario</AppButton>
    </div>

    <!-- Filtros -->
    <div class="mt-6 flex flex-wrap items-center gap-3">
        <div class="relative min-w-60 flex-1">
            <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-graphite" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7" /><path d="m21 21-4.3-4.3" /></svg>
            <input v-model="q" type="search" class="input pl-9" placeholder="Buscar por nombre, correo o celular" aria-label="Buscar usuarios" />
        </div>
        <div class="inline-flex flex-wrap rounded-2xl bg-cream-dark p-1">
            <button
                v-for="t in roleTabs"
                :key="t.value"
                :class="['min-h-10 rounded-xl px-3 py-2 text-sm font-medium transition sm:min-h-0 sm:py-1.5', role === t.value ? 'bg-white/[0.05] shadow-sm' : 'text-graphite']"
                @click="role = t.value"
            >
                {{ t.label }} <span class="text-xs text-graphite">{{ total(t.value) }}</span>
            </button>
        </div>
        <select v-model="status" class="input w-auto" aria-label="Estado">
            <option value="">Activos e inactivos</option>
            <option value="active">Solo activos</option>
            <option value="inactive">Solo inactivos</option>
        </select>
        <div class="flex shrink-0 rounded-full border border-white/10 p-1" role="group" aria-label="Vista">
            <button
                v-for="v in [{ k: 'cards', l: 'Tarjetas' }, { k: 'table', l: 'Tabla' }]"
                :key="v.k"
                type="button"
                :aria-pressed="view === v.k"
                :class="['min-h-9 rounded-full px-4 text-sm font-semibold transition', view === v.k ? 'bg-neon/15 text-neon' : 'text-muted hover:text-fg']"
                @click="view = v.k"
            >{{ v.l }}</button>
        </div>
    </div>

    <!-- Lista -->
    <div :class="['mt-4 transition-opacity', loading && 'opacity-60']">
        <EmptyState v-if="!users.data.length" title="No hay usuarios con esos filtros" />

        <!-- Tarjetas de perfil -->
        <ul v-else-if="view === 'cards'" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="u in users.data" :key="u.id" :class="['card flex flex-col gap-4 transition', !u.is_active && 'opacity-60']">
                <div class="flex items-center gap-4">
                    <Avatar :src="u.avatar_url" :name="u.name" size="size-16 text-xl" rounded="rounded-3xl" class="ring-2 ring-neon/30 ring-offset-2 ring-offset-deep" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-fg">{{ u.name }} <span v-if="u.is_me" class="text-xs text-graphite">(tú)</span></p>
                        <p class="truncate text-sm text-graphite">{{ u.email }}</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <span :class="['rounded-full px-2.5 py-0.5 text-xs font-semibold', roleStyle[u.role]]">{{ u.role_label }}</span>
                            <span v-if="!u.is_active" class="rounded-full bg-danger/15 px-2.5 py-0.5 text-xs font-semibold text-danger">Inactivo</span>
                        </div>
                    </div>
                </div>
                <dl class="grid grid-cols-3 gap-2 rounded-2xl bg-white/[0.04] px-3 py-2 text-center text-sm">
                    <div><dt class="text-xs text-graphite">Celular</dt><dd class="truncate font-medium">{{ u.phone || '—' }}</dd></div>
                    <div><dt class="text-xs text-graphite">Citas</dt><dd class="font-bold">{{ u.appointments_count }}</dd></div>
                    <div><dt class="text-xs text-graphite">Registro</dt><dd class="font-medium first-letter:uppercase">{{ u.created_at ? shortDate(u.created_at) : '—' }}</dd></div>
                </dl>
                <div class="mt-auto flex items-center justify-between gap-2 border-t border-white/10 pt-3">
                    <ToggleSwitch :model-value="u.is_active" :label="u.is_active ? `Desactivar a ${u.name}` : `Activar a ${u.name}`" :disabled="u.is_me" @toggle="askToggle(u)" />
                    <div class="flex items-center gap-1">
                        <button class="min-h-10 rounded-full px-3 py-1.5 text-sm font-medium text-mint/90 transition hover:bg-white/[0.06]" @click="open(u)">Editar</button>
                        <button v-if="!u.is_me" class="grid size-10 place-items-center rounded-full text-danger/80 transition hover:bg-danger/10 hover:text-danger" :aria-label="`Eliminar a ${u.name}`" title="Eliminar" @click="toDelete = u">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" /></svg>
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <!-- Tabla -->
        <div v-else class="overflow-hidden rounded-2xl bg-white/[0.06] ring-1 ring-white/10">
            <table class="hidden w-full text-sm md:table">
                <thead class="bg-charcoal text-left text-xs tracking-wide text-white/80 uppercase">
                    <tr>
                        <th class="px-4 py-3">Usuario</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Celular</th>
                        <th class="px-4 py-3 text-right">Citas</th>
                        <th class="px-4 py-3">Registro</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <tr v-for="u in users.data" :key="u.id" :class="['transition', !u.is_active && 'bg-white/[0.02] text-graphite']">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <Avatar :src="u.avatar_url" :name="u.name" size="size-9 text-xs" />
                                <div class="min-w-0">
                                    <p class="font-medium text-fg">{{ u.name }} <span v-if="u.is_me" class="text-xs text-graphite">(tú)</span></p>
                                    <p class="truncate text-xs text-graphite">{{ u.email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3"><span :class="['rounded-full px-2.5 py-1 text-xs font-semibold', roleStyle[u.role]]">{{ u.role_label }}</span></td>
                        <td class="px-4 py-3">{{ u.phone || '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ u.appointments_count }}</td>
                        <td class="px-4 py-3 first-letter:uppercase">{{ u.created_at ? shortDate(u.created_at) : '—' }}</td>
                        <td class="px-4 py-3">
                            <ToggleSwitch
                                :model-value="u.is_active"
                                :label="u.is_active ? `Desactivar a ${u.name}` : `Activar a ${u.name}`"
                                :disabled="u.is_me"
                                @toggle="askToggle(u)"
                            />
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <button class="rounded-full px-3 py-1.5 text-sm font-medium text-mint/90 transition hover:bg-white/[0.06]" @click="open(u)">Editar</button>
                                <button
                                    v-if="!u.is_me"
                                    class="grid size-8 place-items-center rounded-full text-danger/80 transition hover:bg-danger/10 hover:text-danger"
                                    :aria-label="`Eliminar a ${u.name}`"
                                    title="Eliminar"
                                    @click="toDelete = u"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Celular: tarjetas -->
            <ul class="divide-y divide-white/10 md:hidden">
                <li v-for="u in users.data" :key="u.id" :class="['flex items-center gap-3 p-4', !u.is_active && 'opacity-60']">
                    <Avatar :src="u.avatar_url" :name="u.name" size="size-10 text-sm" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ u.name }}</p>
                        <p class="truncate text-xs text-graphite">{{ u.email }}</p>
                        <span :class="['mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold', roleStyle[u.role]]">{{ u.role_label }}{{ u.is_active ? '' : ' · inactivo' }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <ToggleSwitch :model-value="u.is_active" :show-text="false" :label="u.is_active ? `Desactivar a ${u.name}` : `Activar a ${u.name}`" :disabled="u.is_me" @toggle="askToggle(u)" />
                        <button class="min-h-10 rounded-full px-3 py-2 text-sm font-medium text-mint/90 hover:bg-white/[0.06]" @click="open(u)">Editar</button>
                        <button v-if="!u.is_me" class="grid size-10 place-items-center rounded-full text-danger/80 hover:bg-danger/10" :aria-label="`Eliminar a ${u.name}`" @click="toDelete = u">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" /></svg>
                        </button>
                    </div>
                </li>
            </ul>
        </div>

        <!-- Paginación -->
        <Pagination
            v-if="users.data.length"
            v-model:page="currentPage"
            v-model:size="perPage"
            :pages="users.last_page"
            :total="users.total"
            :from="users.from ?? 0"
            :to="users.to ?? 0"
            :sizes="[12, 24, 48]"
            label="usuarios"
        />
    </div>

    <!-- Crear / editar -->
    <Modal :show="!!editing" :title="editing?.id ? 'Editar usuario' : 'Nuevo usuario'" @close="close">
        <form class="space-y-3" @submit.prevent="save">
            <div>
                <label class="label" for="u-name">Nombre</label>
                <input id="u-name" v-model="form.name" class="input" required maxlength="100" />
                <p v-if="form.errors.name" class="mt-1 text-sm text-danger">{{ form.errors.name }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="u-email">Correo</label>
                    <input id="u-email" v-model="form.email" type="email" class="input" required />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-danger">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label class="label" for="u-phone">Celular</label>
                    <input id="u-phone" v-model="form.phone" type="tel" class="input" maxlength="30" />
                </div>
            </div>
            <div>
                <label class="label">Rol</label>
                <div class="grid grid-cols-3 gap-2">
                    <label
                        v-for="r in roles"
                        :key="r.value"
                        :class="['cursor-pointer rounded-2xl px-3 py-2 text-center text-sm font-medium ring-1 transition', form.role === r.value ? 'bg-neon/15 text-mint ring-neon/60' : 'bg-white/[0.05] ring-white/15 hover:ring-white/30']"
                    >
                        <input v-model="form.role" type="radio" :value="r.value" class="sr-only" /> {{ r.label }}
                    </label>
                </div>
                <p v-if="form.errors.role" class="mt-1 text-sm text-danger">{{ form.errors.role }}</p>
                <p v-if="form.role === 'barber' && editing?.role !== 'barber'" class="mt-1 text-xs text-graphite">Se le creará su ficha de barbero. Actívala y asígnale servicios en «Barberos».</p>
                <p v-if="editing?.role === 'barber' && form.role !== 'barber'" class="mt-1 text-xs text-warn">Dejará de recibir reservas; su historial se conserva.</p>
            </div>
            <div>
                <label class="label" for="u-pass">{{ editing?.id ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                <input id="u-pass" v-model="form.password" type="password" class="input" :required="!editing?.id" autocomplete="new-password" />
                <p class="mt-1 text-xs text-graphite">Mínimo 8 caracteres, con letras y números.</p>
                <p v-if="form.errors.password" class="mt-1 text-sm text-danger">{{ form.errors.password }}</p>
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="form.is_active" type="checkbox" class="size-5 rounded text-barber" /> Cuenta activa (puede iniciar sesión)</label>
            <p v-if="form.errors.is_active" class="text-sm text-danger">{{ form.errors.is_active }}</p>
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <AppButton variant="ghost" @click="close">Cancelar</AppButton>
                <AppButton type="submit" :loading="form.processing">Guardar</AppButton>
            </div>
        </form>
    </Modal>

    <Modal :show="!!toConfirm" title="¿Desactivar esta cuenta?" @close="toConfirm = null">
        <p v-if="toConfirm" class="text-graphite">
            <strong class="text-fg">{{ toConfirm.name }}</strong> no podrá iniciar sesión y se cerrarán sus sesiones abiertas.
            Su historial de citas se conserva y puedes reactivarla cuando quieras.
        </p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <AppButton variant="ghost" @click="toConfirm = null">Volver</AppButton>
            <AppButton @click="toggle(toConfirm)">Sí, desactivar</AppButton>
        </div>
    </Modal>

    <Modal :show="!!toDelete" :title="toDelete?.appointments_count ? 'No se puede eliminar' : '¿Eliminar este usuario?'" @close="toDelete = null">
        <div v-if="toDelete" class="space-y-3 text-muted">
            <p v-if="!toDelete.appointments_count">
                Vas a eliminar a <strong class="text-fg">{{ toDelete.name }}</strong> ({{ toDelete.email }}). Esta acción <strong class="text-danger">no se puede deshacer</strong>.
            </p>
            <p v-else class="rounded-2xl border border-warn/30 bg-warn/10 px-4 py-3 text-sm text-warn">
                <strong>{{ toDelete.name }}</strong> tiene {{ toDelete.appointments_count }} {{ toDelete.appointments_count === 1 ? 'cita' : 'citas' }} en su historial. Para no perder esos datos ni los reportes, no se puede eliminar: desactívalo en su lugar.
            </p>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <AppButton variant="ghost" @click="toDelete = null">Cancelar</AppButton>
            <AppButton v-if="!toDelete?.appointments_count" variant="danger-ghost" class="border border-danger/50 bg-danger/10" :loading="deleting" @click="destroy">Sí, eliminar</AppButton>
            <AppButton v-else @click="toConfirm = toDelete.is_active ? toDelete : null; toDelete = null">{{ toDelete?.is_active ? 'Desactivar en su lugar' : 'Entendido' }}</AppButton>
        </div>
    </Modal>
</template>
