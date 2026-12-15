<script setup>
defineProps({ status: String, label: String });

const styles = {
    pending: 'border-warn/50 text-warn',
    confirmed: 'border-info/50 text-info',
    completed: 'border-neon/50 text-neon',
    cancelled: 'border-white/15 text-muted line-through',
    no_show: 'border-danger/50 text-danger',
};
</script>

<template>
    <span :class="['inline-flex items-center gap-1.5 rounded-full border bg-white/[0.05] px-2.5 py-0.5 text-xs font-semibold backdrop-blur transition-colors', styles[status]]">
        <span class="size-1.5 rounded-full bg-current" />
        {{ label }}
    </span>
</template>
