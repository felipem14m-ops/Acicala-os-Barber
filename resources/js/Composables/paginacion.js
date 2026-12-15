import { computed, ref, watch } from 'vue';

/**
 * Paginación y orden en el cliente para listas ya cargadas.
 * Vuelve a la página 1 cuando cambian los filtros (la lista de origen).
 */
export function usePaginacion(source, { perPage = 10, sortKey = null, sortDir = 'asc' } = {}) {
    const page = ref(1);
    const size = ref(perPage);
    const sort = ref({ key: sortKey, dir: sortDir });

    const sorted = computed(() => {
        const { key, dir } = sort.value;
        if (!key) return source.value;
        const factor = dir === 'asc' ? 1 : -1;
        return [...source.value].sort((a, b) => {
            const x = a[key] ?? '';
            const y = b[key] ?? '';
            return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), 'es', { numeric: true })) * factor;
        });
    });

    const total = computed(() => sorted.value.length);
    const pages = computed(() => Math.max(1, Math.ceil(total.value / size.value)));
    const items = computed(() => sorted.value.slice((page.value - 1) * size.value, page.value * size.value));
    const from = computed(() => (total.value ? (page.value - 1) * size.value + 1 : 0));
    const to = computed(() => Math.min(total.value, page.value * size.value));

    const sortBy = (key) => {
        sort.value = { key, dir: sort.value.key === key && sort.value.dir === 'asc' ? 'desc' : 'asc' };
        page.value = 1;
    };

    watch([() => source.value.length, size], () => (page.value = 1));
    watch(pages, (n) => page.value > n && (page.value = n));

    return { page, size, sort, sortBy, items, total, pages, from, to };
}
