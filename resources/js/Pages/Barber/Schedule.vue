<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import { todayISO } from '@/Composables/format';

const props = defineProps({ days: Array, blockedDays: Array });

const names = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
const order = [1, 2, 3, 4, 5, 6, 0];

// Estado editable: los 7 días, con bandera "trabaja".
const week = order.map((d) => {
    const existing = props.days.find((x) => x.day_of_week === d);
    return {
        day_of_week: d,
        enabled: !!existing,
        start_time: existing?.start_time ?? '09:00',
        end_time: existing?.end_time ?? '19:00',
        breaks: existing?.breaks?.map((b) => ({ ...b })) ?? [],
    };
});

const form = useForm({ week });
const save = () =>
    form
        .transform((d) => ({ days: d.week.filter((x) => x.enabled).map(({ enabled, ...rest }) => rest) }))
        .put(route('barber.schedule.update'), { preserveScroll: true });

const block = useForm({ date: '', reason: '' });
const addBlock = () => block.post(route('barber.blocked-days.store'), { preserveScroll: true, onSuccess: () => block.reset() });
const removeBlock = (b) =>
    router.delete(route('barber.blocked-days.destroy', b.id), {
        preserveScroll: true,
        optimistic: (p) => ({ blockedDays: p.blockedDays.filter((x) => x.id !== b.id) }),
    });

const fmt = (d) => {
    const s = new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(`${d.slice(0, 10)}T12:00:00`));
    return s.charAt(0).toUpperCase() + s.slice(1);
};
</script>

<template>
    <Head title="Mi horario" />
    <h1 class="page-title">Mi horario</h1>

    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_340px]">
        <form class="card space-y-3" @submit.prevent="save">
            <h2 class="font-semibold">Horario semanal</h2>
            <div v-for="(d, i) in form.week" :key="d.day_of_week" class="rounded-2xl border border-white/10 p-3">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex min-h-11 w-full cursor-pointer items-center gap-3 font-medium sm:w-32">
                        <input v-model="d.enabled" type="checkbox" class="size-5 rounded text-barber" /> {{ names[d.day_of_week] }}
                    </label>
                    <template v-if="d.enabled">
                        <input v-model="d.start_time" type="time" class="input min-w-0 flex-1 sm:w-32 sm:flex-none" aria-label="Hora de inicio" />
                        <span class="text-graphite">a</span>
                        <input v-model="d.end_time" type="time" class="input min-w-0 flex-1 sm:w-32 sm:flex-none" aria-label="Hora de fin" />
                        <button type="button" class="link w-full text-left text-sm sm:w-auto" @click="d.breaks.push({ start_time: '13:00', end_time: '14:00' })">+ descanso</button>
                    </template>
                    <span v-else class="text-sm text-graphite">No trabaja</span>
                </div>
                <TransitionGroup v-if="d.enabled" name="list" tag="div" class="relative mt-2 space-y-2 sm:pl-32">
                    <div v-for="(b, j) in d.breaks" :key="j" class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="w-full text-graphite sm:w-auto">Descanso</span>
                        <input v-model="b.start_time" type="time" class="input min-w-0 flex-1 py-1.5 sm:w-28 sm:flex-none" aria-label="Inicio del descanso" />
                        <span class="text-graphite">a</span>
                        <input v-model="b.end_time" type="time" class="input min-w-0 flex-1 py-1.5 sm:w-28 sm:flex-none" aria-label="Fin del descanso" />
                        <button type="button" class="grid size-10 shrink-0 place-items-center rounded-full text-danger hover:bg-danger/10" aria-label="Quitar descanso" @click="d.breaks.splice(j, 1)">✕</button>
                    </div>
                </TransitionGroup>
            </div>
            <p v-if="form.hasErrors" class="rounded-2xl bg-danger/10 px-3 py-2 text-sm text-danger">
                Revisa las horas: la hora final debe ser posterior a la inicial (también en los descansos).
            </p>
            <div class="flex justify-end">
                <AppButton type="submit" :loading="form.processing">Guardar horario</AppButton>
            </div>
        </form>

        <div class="card self-start">
            <h2 class="font-semibold">Días bloqueados</h2>
            <p class="mt-1 text-sm text-graphite">Vacaciones, citas médicas, festivos… Ese día no se podrá reservar contigo.</p>
            <form class="mt-4 space-y-2" @submit.prevent="addBlock">
                <input v-model="block.date" type="date" :min="todayISO()" class="input" required />
                <input v-model="block.reason" type="text" class="input" placeholder="Motivo (opcional)" />
                <p v-if="block.errors.date" class="text-sm text-danger">{{ block.errors.date }}</p>
                <AppButton type="submit" variant="secondary" block :loading="block.processing">Bloquear día</AppButton>
            </form>
            <TransitionGroup name="list" tag="ul" class="relative mt-4 space-y-2">
                <li v-for="b in blockedDays" :key="b.id" class="flex items-center justify-between rounded-2xl bg-white/[0.05] px-3 py-2 ring-1 ring-white/10 text-sm">
                    <span><span>{{ fmt(b.date) }}</span><span v-if="b.reason" class="text-graphite"> · {{ b.reason }}</span></span>
                    <button class="grid size-10 shrink-0 place-items-center rounded-full text-danger hover:bg-danger/10" aria-label="Desbloquear" @click="removeBlock(b)">✕</button>
                </li>
            </TransitionGroup>
        </div>
    </div>
</template>
