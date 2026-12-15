import { reactive } from 'vue';

const toasts = reactive([]);
let seq = 0;

/** Toasts globales: const { success, error } = useAvisos() */
export function useAvisos() {
    const push = (message, type = 'success', timeout = 3500) => {
        if (!message) return;
        const id = ++seq;
        toasts.push({ id, message, type });
        setTimeout(() => dismiss(id), timeout);
    };
    const dismiss = (id) => {
        const i = toasts.findIndex((t) => t.id === id);
        if (i !== -1) toasts.splice(i, 1);
    };

    return {
        toasts,
        dismiss,
        success: (m) => push(m, 'success'),
        error: (m) => push(m, 'error', 5000),
        info: (m) => push(m, 'info'),
    };
}
