<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import BotonApp from '@/Components/BotonApp.vue';
import Modal from '@/Components/Modal.vue';
import Interruptor from '@/Components/Interruptor.vue';
import { money, minutes } from '@/Composables/formato';

defineProps({ services: Array });

const editing = ref(null); // null = cerrado, {} = nuevo, {id..} = editar
const form = useForm({ name: '', description: '', duracion_minutos: 30, price: 25000, activo: true });

const open = (service = {}) => {
    editing.value = service;
    form.clearErrors();
    form.defaults({ name: '', description: '', duracion_minutos: 30, price: 25000, activo: true, ...service });
    form.reset();
};
const close = () => (editing.value = null);
const save = () => {
    const opts = { preserveScroll: true, onSuccess: close };
    editing.value.id ? form.put(route('admin.services.update', editing.value.id), opts) : form.post(route('admin.services.store'), opts);
};

const toggle = (s) =>
    router.put(route('admin.services.update', s.id), { ...s, activo: !s.activo }, {
        preserveScroll: true,
        optimistic: (p) => ({ services: p.services.map((x) => (x.id === s.id ? { ...x, activo: !s.activo } : x)) }),
    });
</script>

<template>
    <Head title="Servicios" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Servicios</h1>
        <BotonApp @click="open()">+ Nuevo servicio</BotonApp>
    </div>

    <!-- Móvil: tarjetas -->
    <ul class="mt-6 space-y-3 md:hidden">
        <li v-for="s in services" :key="s.id" :class="['card transition', !s.activo && 'opacity-60']">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold">{{ s.name }}</p>
                    <p class="mt-0.5 text-sm text-graphite">{{ s.description }}</p>
                </div>
                <p class="shrink-0 font-bold text-neon">{{ money(s.price) }}</p>
            </div>
            <div class="mt-3 flex items-center justify-between gap-3 border-t border-white/10 pt-3">
                <span class="text-sm text-muted">{{ minutes(s.duracion_minutos) }}</span>
                <div class="flex items-center gap-3">
                    <Interruptor :model-value="s.activo" :label="s.activo ? `Desactivar ${s.name}` : `Activar ${s.name}`" @toggle="toggle(s)" />
                    <button class="link text-sm" @click="open(s)">Editar</button>
                </div>
            </div>
        </li>
    </ul>

    <div class="card mt-6 hidden overflow-x-auto p-0 md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-graphite">
                <tr><th class="px-5 py-3">Servicio</th><th class="px-5 py-3">Duración</th><th class="px-5 py-3">Precio</th><th class="px-5 py-3">Estado</th><th /></tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <tr v-for="s in services" :key="s.id" :class="['transition', !s.activo && 'opacity-50']">
                    <td class="px-5 py-3"><p class="font-semibold">{{ s.name }}</p><p class="text-graphite">{{ s.description }}</p></td>
                    <td class="px-5 py-3">{{ minutes(s.duracion_minutos) }}</td>
                    <td class="px-5 py-3 font-semibold">{{ money(s.price) }}</td>
                    <td class="px-5 py-3">
                        <Interruptor :model-value="s.activo" :label="s.activo ? `Desactivar ${s.name}` : `Activar ${s.name}`" @toggle="toggle(s)" />
                    </td>
                    <td class="px-5 py-3 text-right"><button class="link" @click="open(s)">Editar</button></td>
                </tr>
            </tbody>
        </table>
    </div>

    <Modal :show="!!editing" :title="editing?.id ? 'Editar servicio' : 'Nuevo servicio'" @close="close">
        <form class="space-y-4" @submit.prevent="save">
            <div>
                <label class="label">Nombre</label>
                <input v-model="form.name" class="input" required />
                <p v-if="form.errors.name" class="mt-1 text-sm text-danger">{{ form.errors.name }}</p>
            </div>
            <div>
                <label class="label">Descripción</label>
                <textarea v-model="form.description" rows="2" class="input" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Duración (min)</label>
                    <input v-model.number="form.duracion_minutos" type="number" min="5" step="5" class="input" required />
                    <p v-if="form.errors.duracion_minutos" class="mt-1 text-sm text-danger">{{ form.errors.duracion_minutos }}</p>
                </div>
                <div>
                    <label class="label">Precio (COP)</label>
                    <input v-model.number="form.price" type="number" min="0" step="1000" class="input" required />
                    <p v-if="form.errors.price" class="mt-1 text-sm text-danger">{{ form.errors.price }}</p>
                </div>
            </div>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input v-model="form.activo" type="checkbox" class="size-5 rounded text-barber" /> Disponible para reservar</label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <BotonApp variant="ghost" @click="close">Cancelar</BotonApp>
                <BotonApp type="submit" :loading="form.processing">Guardar</BotonApp>
            </div>
        </form>
    </Modal>
</template>
